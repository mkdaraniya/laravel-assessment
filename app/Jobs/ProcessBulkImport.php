<?php

namespace App\Jobs;

use App\Services\BulkImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessBulkImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800; // 30 minutes for large imports
    public $tries = 1;

    public function __construct(
        private string $csvPath,
        private int $importLogId
    ) {}

    public function handle(BulkImportService $importService): void
    {
        try {
            $importService->importUsers($this->csvPath, $this->importLogId);
            if (file_exists($this->csvPath)) {
                unlink($this->csvPath);
            }
        } catch (\Exception $e) {
            $importLog = \App\Models\ImportLog::find($this->importLogId);
            if ($importLog) {
                $importLog->update([
                    'status' => 'failed',
                    'errors' => array_merge($importLog->errors ?? [], ['Processing error: ' . $e->getMessage()])
                ]);
            }
            Log::error('Bulk import failed', [
                'error' => $e->getMessage(),
                'import_log_id' => $this->importLogId
            ]);
            throw $e;
        }
    }

    public function failed(\Exception $exception)
    {
        Log::error('Bulk import job failed permanently', [
            'error' => $exception->getMessage(),
            'import_log_id' => $this->importLogId
        ]);
    }
}
