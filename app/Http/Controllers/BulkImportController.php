<?php

namespace App\Http\Controllers;

use App\Services\BulkImportService;
use App\Models\ImportLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Response;

class BulkImportController extends Controller
{
    private BulkImportService $importService;

    public function __construct(BulkImportService $importService)
    {
        $this->importService = $importService;
    }

    public function show()
    {
        // Get recent import logs for status display
        $recentImports = ImportLog::orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('import.index', compact('recentImports'));
    }

    public function importUsers(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file' => 'required|file|mimes:csv,txt|max:51200', // 50MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $file = $request->file('csv_file');
            $filename = $file->getClientOriginalName();
            $tempPath = $file->store('temp');
            $fullPath = Storage::path($tempPath);

            $importLog = $this->importService->importUsersAsync($fullPath, $filename);

            return response()->json([
                'success' => true,
                'message' => 'Import queued for processing',
                'data' => [
                    'import_log_id' => $importLog->id,
                    'queued' => true
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getImportStatus($importLogId)
    {
        $importLog = ImportLog::findOrFail($importLogId);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $importLog->id,
                'status' => $importLog->status,
                'filename' => $importLog->filename,
                'total_rows' => $importLog->total_rows,
                'imported_rows' => $importLog->imported_rows,
                'updated_rows' => $importLog->updated_rows,
                'invalid_rows' => $importLog->invalid_rows,
                'duplicate_rows' => $importLog->duplicate_rows,
                'errors' => $importLog->errors,
                'created_at' => $importLog->created_at,
                'updated_at' => $importLog->updated_at,
                'progress' => $importLog->total_rows > 0 ?
                    round((($importLog->imported_rows + $importLog->updated_rows) / $importLog->total_rows) * 100, 2) : 0
            ]
        ]);
    }

    public function downloadSampleCsv()
    {
        $csvContent = $this->importService->generateSampleCsv();

        $filename = 'sample_users_import.csv';

        return Response::make($csvContent, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
