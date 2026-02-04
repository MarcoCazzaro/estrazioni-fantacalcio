<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class XlsxParserService
{
    private const PLAYERS_PER_TEAM = 25;

    private const ROLE_DISTRIBUTION = [
        'P' => 3,
        'D' => 8,
        'C' => 8,
        'A' => 6,
    ];

    private const HEADER_ROWS = 4;

    private const TEAM_BLOCK_SIZE = 27; // 1 header + 1 empty + 25 players

    /**
     * Parse an XLSX file containing fantasy football team rosters.
     *
     * @return array{header: array, teams: array}
     *
     * @throws \Exception
     */
    public function parse(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $worksheet = $spreadsheet->getActiveSheet();

        $header = $this->parseHeader($worksheet);
        $teams = $this->parseTeams($worksheet);

        return [
            'header' => $header,
            'teams' => $teams,
        ];
    }

    /**
     * Parse the header section (first 4 rows).
     *
     * @return array{title: string, url: string, note: string}
     */
    private function parseHeader(Worksheet $worksheet): array
    {
        $title = trim((string) $worksheet->getCell('A1')->getValue());
        $url = trim((string) $worksheet->getCell('A2')->getValue());
        $note = trim((string) $worksheet->getCell('A3')->getValue());

        return [
            'title' => $title,
            'url' => $url,
            'note' => $note,
        ];
    }

    /**
     * Parse all teams from the worksheet.
     * Teams are arranged in 2-column blocks.
     *
     * @return array<int, array{name: string, players: array, creditsRemaining: int}>
     *
     * @throws \Exception
     */
    private function parseTeams(Worksheet $worksheet): array
    {
        $teams = [];
        $highestColumn = $worksheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        $highestRow = $worksheet->getHighestRow();

        // Each team occupies 2 columns (name+role, team+cost)
        // Teams are laid out horizontally first, then vertically
        $startRow = self::HEADER_ROWS + 1; // Row 5
        $colIndex = 1; // Column A = 1

        while ($colIndex <= $highestColumnIndex) {
            $row = $startRow;

            while ($row <= $highestRow) {
                $teamName = trim((string) $worksheet->getCellByColumnAndRow($colIndex, $row)->getValue());

                // Skip empty cells
                if ($teamName === '') {
                    $row++;

                    continue;
                }

                // Check if this looks like a team header (not a player row)
                $secondColValue = trim((string) $worksheet->getCellByColumnAndRow($colIndex + 1, $row)->getValue());

                // Team header row has "Crediti rimasti" text or numeric value in second column
                // Or it's simply the team name row followed by players
                if ($this->isTeamHeader($worksheet, $colIndex, $row)) {
                    $team = $this->parseTeamBlock($worksheet, $colIndex, $row);
                    if ($team !== null) {
                        $teams[] = $team;
                    }
                    $row += self::TEAM_BLOCK_SIZE;
                } else {
                    $row++;
                }
            }

            // Move to next pair of columns (skip 2 columns + 1 separator column)
            $colIndex += 3;
        }

        return $teams;
    }

    /**
     * Check if the current row is a team header.
     */
    private function isTeamHeader(Worksheet $worksheet, int $colIndex, int $row): bool
    {
        $cellValue = trim((string) $worksheet->getCellByColumnAndRow($colIndex, $row)->getValue());
        $nextRowValue = trim((string) $worksheet->getCellByColumnAndRow($colIndex, $row + 1)->getValue());

        // A team header is followed by an empty row or column headers
        // The next row after header should be empty or contain role letters (P, D, C, A)
        if ($cellValue !== '' && ($nextRowValue === '' || in_array(strtoupper($nextRowValue), ['P', 'D', 'C', 'A'], true))) {
            return true;
        }

        // Check if the second column contains "Crediti rimasti" value
        $secondColValue = trim((string) $worksheet->getCellByColumnAndRow($colIndex + 1, $row)->getValue());
        if (is_numeric($secondColValue) || $secondColValue === '') {
            // Check if next row has role indicator
            $nextRowFirstCol = trim((string) $worksheet->getCellByColumnAndRow($colIndex, $row + 2)->getValue());
            if (in_array(strtoupper(substr($nextRowFirstCol, 0, 1)), ['P', 'D', 'C', 'A'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parse a single team block.
     *
     * @return array{name: string, players: array, creditsRemaining: int}|null
     */
    private function parseTeamBlock(Worksheet $worksheet, int $colIndex, int $startRow): ?array
    {
        $teamName = trim((string) $worksheet->getCellByColumnAndRow($colIndex, $startRow)->getValue());
        $creditsValue = $worksheet->getCellByColumnAndRow($colIndex + 1, $startRow)->getValue();
        $creditsRemaining = is_numeric($creditsValue) ? (int) $creditsValue : 0;

        if ($teamName === '') {
            return null;
        }

        $players = [];
        $playerRow = $startRow + 2; // Skip team header and empty row

        for ($i = 0; $i < self::PLAYERS_PER_TEAM; $i++) {
            $player = $this->parsePlayerRow($worksheet, $colIndex, $playerRow + $i);
            if ($player !== null) {
                $players[] = $player;
            }
        }

        // Validate player distribution
        $this->validatePlayerDistribution($players, $teamName);

        return [
            'name' => $teamName,
            'players' => $players,
            'creditsRemaining' => $creditsRemaining,
        ];
    }

    /**
     * Parse a single player row.
     *
     * @return array{role: string, name: string, team: string, cost: int, hasAsterisk: bool}|null
     */
    private function parsePlayerRow(Worksheet $worksheet, int $colIndex, int $row): ?array
    {
        $firstCol = trim((string) $worksheet->getCellByColumnAndRow($colIndex, $row)->getValue());
        $secondCol = trim((string) $worksheet->getCellByColumnAndRow($colIndex + 1, $row)->getValue());

        if ($firstCol === '' && $secondCol === '') {
            return null;
        }

        // First column format: "R Nome" or "R *Nome" where R is role (P/D/C/A)
        // Check for asterisk (player no longer in championship)
        $hasAsterisk = str_contains($firstCol, '*');
        $firstCol = str_replace('*', '', $firstCol);
        $firstCol = trim($firstCol);

        // Extract role (first character)
        $role = strtoupper(substr($firstCol, 0, 1));
        if (! in_array($role, ['P', 'D', 'C', 'A'], true)) {
            return null;
        }

        // Extract player name (everything after the role)
        $name = trim(substr($firstCol, 1));
        if ($name === '') {
            return null;
        }

        // Second column format: "Team Cost" (e.g., "Rom 1" or "Juv 15")
        $parts = preg_split('/\s+/', $secondCol);
        $team = $parts[0] ?? '';
        $cost = isset($parts[1]) && is_numeric($parts[1]) ? (int) $parts[1] : 0;

        return [
            'role' => $role,
            'name' => $name,
            'team' => $team,
            'cost' => $cost,
            'hasAsterisk' => $hasAsterisk,
        ];
    }

    /**
     * Validate that a team has the correct player distribution.
     *
     *
     * @throws \Exception
     */
    private function validatePlayerDistribution(array $players, string $teamName): void
    {
        $distribution = ['P' => 0, 'D' => 0, 'C' => 0, 'A' => 0];

        foreach ($players as $player) {
            if (isset($distribution[$player['role']])) {
                $distribution[$player['role']]++;
            }
        }

        foreach (self::ROLE_DISTRIBUTION as $role => $expected) {
            if ($distribution[$role] !== $expected) {
                throw new \Exception(
                    "Squadra '{$teamName}': numero di giocatori non valido per ruolo {$role}. ".
                    "Attesi: {$expected}, trovati: {$distribution[$role]}"
                );
            }
        }
    }
}
