<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class XlsxParserService
{
    private const PLAYERS_PER_TEAM = 25;

    private const HEADER_ROWS = 4;

    private const TEAM_BLOCK_HEIGHT = 29; // team name + column header + 25 players + credits row + empty row

    private const COLUMNS_PER_TEAM = 5; // Role, Name, Team, Cost, empty separator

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
     * Parse the header section (first 3 rows).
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
     *
     * @return array<int, array{name: string, players: array, creditsRemaining: int}>
     */
    private function parseTeams(Worksheet $worksheet): array
    {
        $teams = [];
        $highestRow = $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        // Teams start at row 5, arranged in pairs horizontally
        // Each team occupies 5 columns (Role, Name, Team, Cost, separator)
        $startRow = self::HEADER_ROWS + 1;

        // Find all team starting positions (columns)
        $teamColumns = [];
        for ($col = 1; $col <= $highestColumnIndex; $col += self::COLUMNS_PER_TEAM) {
            $teamColumns[] = $col;
        }

        // Parse teams row by row (each row of team blocks)
        $row = $startRow;
        while ($row <= $highestRow) {
            // Check if this row contains team names
            $foundTeamInRow = false;

            foreach ($teamColumns as $colIndex) {
                $cellValue = trim((string) $worksheet->getCell([$colIndex, $row])->getValue());

                // Skip if empty or if it's a header row (Ruolo)
                if ($cellValue === '' || $cellValue === 'Ruolo') {
                    continue;
                }

                // Check if next row is the column header row
                $nextRowValue = trim((string) $worksheet->getCell([$colIndex, $row + 1])->getValue());
                if ($nextRowValue === 'Ruolo') {
                    $team = $this->parseTeamBlock($worksheet, $colIndex, $row);
                    if ($team !== null) {
                        $teams[] = $team;
                        $foundTeamInRow = true;
                    }
                }
            }

            // Move to next potential team block row
            if ($foundTeamInRow) {
                $row += self::TEAM_BLOCK_HEIGHT;
            } else {
                $row++;
            }
        }

        return $teams;
    }

    /**
     * Parse a single team block.
     *
     * @return array{name: string, players: array, creditsRemaining: int}|null
     */
    private function parseTeamBlock(Worksheet $worksheet, int $colIndex, int $startRow): ?array
    {
        $teamName = trim((string) $worksheet->getCell([$colIndex, $startRow])->getValue());

        if ($teamName === '') {
            return null;
        }

        $players = [];
        $playerStartRow = $startRow + 2; // Skip team name and column header rows

        for ($i = 0; $i < self::PLAYERS_PER_TEAM; $i++) {
            $player = $this->parsePlayerRow($worksheet, $colIndex, $playerStartRow + $i);
            if ($player !== null) {
                $players[] = $player;
            }
        }

        // Parse credits remaining from the row after players
        $creditsRow = $playerStartRow + self::PLAYERS_PER_TEAM;
        $creditsCell = trim((string) $worksheet->getCell([$colIndex, $creditsRow])->getValue());
        $creditsRemaining = 0;
        if (preg_match('/(\d+)/', $creditsCell, $matches)) {
            $creditsRemaining = (int) $matches[1];
        }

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
        $role = trim((string) $worksheet->getCell([$colIndex, $row])->getValue());
        $name = trim((string) $worksheet->getCell([$colIndex + 1, $row])->getValue());
        $team = trim((string) $worksheet->getCell([$colIndex + 2, $row])->getValue());
        $costValue = $worksheet->getCell([$colIndex + 3, $row])->getValue();

        // Validate role
        $role = strtoupper($role);
        if (! in_array($role, ['P', 'D', 'C', 'A'], true)) {
            return null;
        }

        if ($name === '') {
            return null;
        }

        // Check for asterisk (player no longer in championship)
        $hasAsterisk = str_contains($name, '*');
        $name = trim(str_replace('*', '', $name));

        $cost = is_numeric($costValue) ? (int) $costValue : 0;

        return [
            'role' => $role,
            'name' => $name,
            'team' => $team,
            'cost' => $cost,
            'hasAsterisk' => $hasAsterisk,
        ];
    }
}
