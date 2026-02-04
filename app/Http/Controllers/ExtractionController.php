<?php

namespace App\Http\Controllers;

use App\Services\XlsxParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExtractionController extends Controller
{
    public function __construct(
        private XlsxParserService $xlsxParser
    ) {}

    /**
     * Display the main extraction page.
     */
    public function index(): Response
    {
        return Inertia::render('Extraction');
    }

    /**
     * Handle XLSX file upload and parse it.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [
            'file.required' => 'Seleziona un file da caricare.',
            'file.file' => 'Il file caricato non è valido.',
            'file.mimes' => 'Il file deve essere in formato Excel (.xlsx o .xls).',
            'file.max' => 'Il file non può superare i 10MB.',
        ]);

        try {
            $data = $this->xlsxParser->parse($request->file('file'));

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
