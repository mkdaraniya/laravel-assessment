<?php

namespace App\Jobs;


use App\Services\ImageUploadService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessImageUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;
    public $tries = 2;

    /**
     * Create a new job instance.
     */
    public function __construct(private string $sessionId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(ImageUploadService $uploadService): void
    {
        try {
            $upload = $uploadService->completeUpload($this->sessionId);
            Log::info('Image upload processing completed', [
                'session_id' => $this->sessionId,
                'upload_id' => $upload->id
            ]);
        } catch (\Exception $e) {
            Log::error('Image upload processing failed', [
                'error' => $e->getMessage(),
                'session_id' => $this->sessionId
            ]);
            throw $e;
        }
    }
}
