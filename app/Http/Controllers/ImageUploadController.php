<?php

namespace App\Http\Controllers;

use App\Services\ImageUploadService;
use App\Models\User;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ImageUploadController extends Controller
{
    private ImageUploadService $uploadService;

    public function __construct(ImageUploadService $uploadService)
    {
        $this->uploadService = $uploadService;
    }

    public function show()
    {
        // Get recent uploads for status display
        $recentUploads = Upload::with(['users' => function ($query) {
            $query->select('id', 'name', 'primary_image_id');
        }])
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        return view('upload.index', compact('recentUploads'));
    }

    public function initializeUpload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'filename' => 'required|string|max:255',
            'mime_type' => 'required|string|in:image/jpeg,image/png,image/gif,image/webp',
            'size' => 'required|integer|min:1|max:52428800', // 50MB
            'checksum' => 'required|string|size:64', // SHA-256
            'total_chunks' => 'required|integer|min:1|max:2000' // Allow more chunks for large files
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $upload = $this->uploadService->initializeUpload(
                $request->filename,
                $request->mime_type,
                $request->size,
                $request->checksum,
                $request->total_chunks
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'session_id' => $upload->upload_session_id,
                    'upload_id' => $upload->id
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function uploadChunk(Request $request, string $sessionId)
    {
        $validator = Validator::make($request->all(), [
            'chunk_number' => 'required|integer|min:1',
            'chunk_data' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $this->uploadService->uploadChunk(
                $sessionId,
                $request->chunk_number,
                $request->chunk_data
            );

            return response()->json([
                'success' => true,
                'message' => 'Chunk uploaded successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function completeUpload(Request $request, string $sessionId)
    {
        try {
            $upload = $this->uploadService->completeUpload($sessionId);

            return response()->json([
                'success' => true,
                'message' => 'Upload completed successfully',
                'data' => [
                    'upload_id' => $upload->id,
                    'status' => $upload->status
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getUploadStatus(string $sessionId)
    {
        $status = $this->uploadService->getUploadStatus($sessionId);

        if (!$status) {
            return response()->json([
                'success' => false,
                'message' => 'Upload session not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $status
        ]);
    }

    public function attachToUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'upload_id' => 'required|exists:uploads,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::transaction(function () use ($request) {
                $user = User::findOrFail($request->user_id);
                $upload = Upload::where('id', $request->upload_id)
                    ->where('status', 'completed')
                    ->firstOrFail();

                // Idempotent check
                if ($user->primary_image_id === $upload->id) {
                    return; // No-op
                }

                $user->update(['primary_image_id' => $upload->id]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Image attached to user successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function bulkCompleteUploads(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'session_ids' => 'required|array|min:1|max:100',
            'session_ids.*' => 'required|string',
            'use_queue' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $sessionIds = $request->session_ids;
            $useQueue = $request->boolean('use_queue', true);

            if ($useQueue) {
                // Process in batches using jobs
                \App\Jobs\ProcessMultipleImageUploads::dispatch($sessionIds);

                return response()->json([
                    'success' => true,
                    'message' => 'Bulk upload processing queued',
                    'data' => [
                        'total_uploads' => count($sessionIds),
                        'queued' => true
                    ]
                ]);
            } else {
                // Process synchronously (not recommended for large batches)
                $results = [];
                foreach ($sessionIds as $sessionId) {
                    try {
                        $upload = $this->uploadService->completeUpload($sessionId);
                        $results[$sessionId] = ['status' => 'completed', 'upload_id' => $upload->id];
                    } catch (\Exception $e) {
                        $results[$sessionId] = ['status' => 'failed', 'error' => $e->getMessage()];
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Bulk upload processing completed',
                    'data' => $results
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
