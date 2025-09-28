@extends('layouts.app')

@section('title', 'Chunked Image Upload')


@section('head')
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.1.1/crypto-js.min.js"></script>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            background: #f5f7fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .upload-area {
            border: 2px dashed #ddd;
            padding: 60px 40px;
            text-align: center;
            margin: 20px 0;
            border-radius: 12px;
            transition: all 0.3s ease;
            background: white;
        }

        .upload-area.dragover {
            border-color: #8b5cf6;
            background: #f3e8ff;
            transform: scale(1.02);
        }

        .upload-area h3 {
            margin: 0 0 10px;
            color: #1f2937;
        }

        .upload-area p {
            margin: 5px 0;
            color: #6b7280;
        }

        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }

        .btn:hover {
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.4);
        }

        .btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280, #4b5563);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #4b5563, #374151);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
        }

        .progress-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .progress {
            width: 100%;
            height: 8px;
            background: #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            margin: 10px 0;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #8b5cf6, #7c3aed);
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 8px;
        }

        .progress-text {
            text-align: center;
            margin-top: 10px;
            font-weight: 600;
            color: #1f2937;
        }

        .result {
            margin: 20px 0;
            padding: 20px;
            border-radius: 12px;
        }

        .result.success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            border: 1px solid #10b981;
            color: #047857;
        }

        .result.error {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            border: 1px solid #ef4444;
            color: #dc2626;
        }

        .result.info {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            border: 1px solid #3b82f6;
            color: #1d4ed8;
        }

        .file-grid {
            display: grid;
            gap: 15px;
            margin: 20px 0;
        }

        .file-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
        }

        .file-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 10px;
        }

        .file-name {
            font-weight: 600;
            color: #1f2937;
            flex: 1;
        }

        .file-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .file-status.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .file-status.uploading {
            background: #dbeafe;
            color: #1e40af;
        }

        .file-status.processing {
            background: #fed7d7;
            color: #c53030;
        }

        .file-status.completed {
            background: #d1fae5;
            color: #047857;
        }

        .file-status.failed {
            background: #fee2e2;
            color: #dc2626;
        }

        .file-info {
            font-size: 14px;
            color: #6b7280;
            margin: 5px 0;
        }

        .file-progress {
            margin-top: 15px;
        }

        .controls {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            margin: 20px 0;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .checkbox-container input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }

        .attach-section {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            padding: 25px;
            border-radius: 12px;
            margin: 30px 0;
            border: 1px solid #f59e0b;
        }

        .user-search {
            margin: 15px 0;
        }

        .user-search input {
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            width: 100%;
            max-width: 400px;
            font-size: 14px;
        }

        .user-select {
            margin: 15px 0;
        }

        .user-select select {
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            width: 100%;
            max-width: 400px;
            background: white;
            font-size: 14px;
        }

        .selected-user-info {
            background: white;
            padding: 15px;
            margin: 15px 0;
            border-radius: 8px;
            border: 1px solid #10b981;
            display: none;
        }

        .batch-info {
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border: 1px solid #6366f1;
        }

        .recent-uploads {
            margin-top: 40px;
        }

        .upload-card {
            background: white;
            padding: 20px;
            margin: 15px 0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #8b5cf6;
        }

        .upload-card.failed {
            border-left-color: #ef4444;
        }

        .upload-card.completed {
            border-left-color: #10b981;
        }

        .upload-card.processing {
            border-left-color: #f59e0b;
        }

        .upload-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .upload-filename {
            font-weight: 600;
            color: #1f2937;
        }

        .upload-meta {
            font-size: 14px;
            color: #6b7280;
        }

        .upload-time {
            font-size: 14px;
            color: #9ca3af;
        }

        .polling-status {
            background: #f3e8ff;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            color: #7c3aed;
            font-weight: 500;
        }

        .variants-info {
            background: #ecfdf5;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border: 1px solid #10b981;
        }

        .variants-info h4 {
            color: #047857;
            margin: 0 0 10px;
        }

        .variants-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
            margin: 15px 0;
        }

        .variant-item {
            background: white;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            font-size: 14px;
        }
    </style>
@endsection

@section('content')

    <div class="container">
        <div class="header">
            <h1>🖼️ Chunked Image Upload with Variants</h1>
            <p>Upload images with automatic variant generation (256px, 512px, 1024px). Supports chunked uploads for
                large files and batch processing for multiple images.</p>
        </div>

        <div class="batch-info">
            <h3>⚡ Batch Upload Features</h3>
            <p>• Upload multiple images simultaneously with drag & drop</p>
            <p>• Automatic variant generation maintaining aspect ratios</p>
            <p>• Background processing for optimal performance</p>
            <p>• Resume capability for interrupted uploads</p>
        </div>

        <div class="upload-area" id="dropArea">
            <h3>📁 Select Your Images</h3>
            <p>Drag and drop image files here or click to browse</p>
            <p style="font-size: 12px;">Supports: JPEG, PNG, GIF, WebP • Up to 50MB per image • Multiple files allowed
            </p>
            <input type="file" id="imageFile" accept="image/*" multiple style="display: none;">
            <button type="button" class="btn" onclick="document.getElementById('imageFile').click()">
                📷 Browse Images
            </button>
        </div>

        <div id="fileInfo" style="display: none;">
            <div class="controls">
                <button id="uploadBtn" class="btn" onclick="startBatchUpload()">
                    🚀 Start Upload
                </button>
                <button id="resumeBtn" class="btn btn-secondary" onclick="resumeUploads()" style="display: none;">
                    ⏯️ Resume Uploads
                </button>
                <button id="clearBtn" class="btn btn-danger" onclick="clearFiles()" style="display: none;">
                    🗑️ Clear All
                </button>
            </div>

            <div id="filesGrid" class="file-grid"></div>
        </div>

        <div id="progressContainer" class="progress-container" style="display: none;">
            <h4>Overall Progress</h4>
            <div class="progress">
                <div class="progress-bar" id="progressBar"></div>
            </div>
            <div class="progress-text" id="progressText">0%</div>
        </div>

        <div class="polling-status" id="pollingStatus" style="display: none;"></div>

        <div id="result"></div>


        @if ($recentUploads && $recentUploads->count() > 0)
            <div class="recent-uploads">
                <h3>📁 Recent Upload History</h3>
                @foreach ($recentUploads as $upload)
                    <div class="upload-card {{ $upload->status }}">
                        <div class="upload-header">
                            <div>
                                <div class="upload-filename">{{ $upload->original_filename }}</div>
                                <div class="upload-meta">
                                    Size: {{ number_format($upload->size / 1024, 1) }} KB
                                    @if ($upload->users && $upload->users->count() > 0)
                                        | Linked to: {{ $upload->users->first()->name }}
                                    @endif
                                </div>
                                @if ($upload->images && $upload->images->count() > 0)
                                    <div class="upload-meta">
                                        Variants: {{ $upload->images->pluck('variant')->join(', ') }}
                                    </div>
                                @endif
                            </div>
                            <div>
                                <div class="file-status {{ $upload->status }}">{{ ucfirst($upload->status) }}</div>
                                <div class="upload-time">{{ $upload->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <script>
        // Set up CSRF token for all requests
        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute(
            'content');

        // Global variables
        let selectedFiles = [];
        let chunkSize = 1024 * 1024; // 1MB chunks
        let activeUploads = new Map();
        let completedUploads = [];
        let pollingInterval = null;
        let searchTimeout = null;

        // DOM elements
        const dropArea = document.getElementById('dropArea');
        const fileInput = document.getElementById('imageFile');
        const fileInfo = document.getElementById('fileInfo');
        const filesGrid = document.getElementById('filesGrid');
        const uploadBtn = document.getElementById('uploadBtn');
        const resumeBtn = document.getElementById('resumeBtn');
        const clearBtn = document.getElementById('clearBtn');
        const progressContainer = document.getElementById('progressContainer');
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const pollingStatus = document.getElementById('pollingStatus');
        const result = document.getElementById('result');
        const attachSection = document.getElementById('attachSection');
        const userSearch = document.getElementById('userSearch');
        const userDropdown = document.getElementById('userDropdown');
        const selectedUserInfo = document.getElementById('selectedUserInfo');
        const selectedUserName = document.getElementById('selectedUserName');
        const attachBtn = document.getElementById('attachBtn');

        // Drag and drop functionality
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });

        function highlight() {
            dropArea.classList.add('dragover');
        }

        function unhighlight() {
            dropArea.classList.remove('dragover');
        }

        dropArea.addEventListener('drop', (e) => {
            const files = Array.from(e.dataTransfer.files);
            if (files.length > 0) {
                handleFilesSelect(files);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFilesSelect(Array.from(e.target.files));
            }
        });

        async function handleFilesSelect(files) {
            const validFiles = [];

            for (const file of files) {
                if (!file.type.startsWith('image/')) {
                    showResult(`❌ ${file.name} is not an image file`, 'error');
                    continue;
                }

                if (file.size > 52428800) { // 50MB limit
                    showResult(`❌ ${file.name} is too large (max 50MB)`, 'error');
                    continue;
                }

                // Calculate checksum
                showResult('🔄 Calculating checksums...', 'info');
                const checksum = await calculateChecksum(file);
                const totalChunks = Math.ceil(file.size / chunkSize);

                validFiles.push({
                    file,
                    checksum,
                    totalChunks,
                    sessionId: null,
                    uploadId: null,
                    uploadedChunks: 0,
                    status: 'pending'
                });
            }

            if (validFiles.length === 0) {
                showResult('❌ No valid image files selected', 'error');
                return;
            }

            selectedFiles.push(...validFiles);
            displaySelectedFiles();
            fileInfo.style.display = 'block';
            clearBtn.style.display = 'inline-block';
            result.innerHTML = '';
        }

        function displaySelectedFiles() {
            filesGrid.innerHTML = '';

            selectedFiles.forEach((fileData, index) => {
                const fileCard = document.createElement('div');
                fileCard.className = 'file-card';
                fileCard.setAttribute('data-index', index);

                fileCard.innerHTML = `
                    <div class="file-header">
                        <div class="file-name">📄 ${fileData.file.name}</div>
                        <div class="file-status ${fileData.status}">${getStatusText(fileData.status)}</div>
                    </div>
                    <div class="file-info">
                        📊 Size: ${formatFileSize(fileData.file.size)} |
                        🧩 Chunks: ${fileData.totalChunks} |
                        🔒 Checksum: ${fileData.checksum.substring(0, 16)}...
                    </div>
                    <div class="file-progress" style="display: none;">
                        <div class="progress">
                            <div class="progress-bar" style="width: 0%;"></div>
                        </div>
                        <div class="progress-text">0%</div>
                    </div>
                `;

                filesGrid.appendChild(fileCard);
            });
        }

        function getStatusText(status) {
            const statusMap = {
                'pending': 'Pending',
                'initializing': 'Initializing',
                'uploading': 'Uploading',
                'processing': 'Processing',
                'completed': 'Completed',
                'failed': 'Failed'
            };
            return statusMap[status] || status;
        }

        async function calculateChecksum(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const wordArray = CryptoJS.lib.WordArray.create(e.target.result);
                        const hash = CryptoJS.SHA256(wordArray);
                        resolve(hash.toString());
                    } catch (error) {
                        reject(error);
                    }
                };
                reader.onerror = reject;
                reader.readAsArrayBuffer(file);
            });
        }

        // Start batch upload for all selected files
        async function startBatchUpload() {
            if (selectedFiles.length === 0) {
                showResult('❌ No files to upload', 'error');
                return;
            }
            uploadBtn.disabled = true;
            resumeBtn.style.display = 'none';
            progressContainer.style.display = 'block';
            let completed = 0;
            for (let i = 0; i < selectedFiles.length; i++) {
                const fileData = selectedFiles[i];
                if (fileData.status === 'completed') continue;
                fileData.status = 'initializing';
                displaySelectedFiles();
                try {
                    await uploadFileInChunks(fileData, i);
                    fileData.status = 'completed';
                    completed++;
                } catch (e) {
                    fileData.status = 'failed';
                    showResult(`❌ Upload failed for ${fileData.file.name}: ${e.message || e}`, 'error');
                }
                updateOverallProgress();
            }
            uploadBtn.disabled = false;
            if (completed > 0) {
                showResult('✅ Upload(s) completed!', 'success');
                attachSection.style.display = 'block';
            }
        }

        // Upload a single file in chunks
        async function uploadFileInChunks(fileData, index) {
            // Step 1: Initialize upload session
            if (!fileData.sessionId) {
                const initResponse = await axios.post('/upload/initialize', {
                    filename: fileData.file.name,
                    mime_type: fileData.file.type,
                    size: fileData.file.size,
                    checksum: fileData.checksum,
                    total_chunks: fileData.totalChunks
                });
                fileData.sessionId = initResponse.data.data.session_id;
                fileData.uploadId = initResponse.data.data.upload_id;
            }

            // Step 2: Upload chunks
            fileData.status = 'uploading';
            displaySelectedFiles();
            const file = fileData.file;

            for (let chunkIndex = fileData.uploadedChunks; chunkIndex < fileData.totalChunks; chunkIndex++) {
                const start = chunkIndex * chunkSize;
                const end = Math.min(start + chunkSize, file.size);
                const chunk = file.slice(start, end);

                const reader = new FileReader();
                const chunkBase64 = await new Promise(resolve => {
                    reader.onload = e => resolve(btoa(
                        new Uint8Array(e.target.result).reduce((data, byte) => data + String
                            .fromCharCode(byte), '')
                    ));
                    reader.readAsArrayBuffer(chunk);
                });

                const formData = {
                    chunk_number: chunkIndex + 1,
                    chunk_data: chunkBase64
                };

                await axios.post(`/upload/${fileData.sessionId}/chunk`, formData);
                fileData.uploadedChunks = chunkIndex + 1;
                updateFileProgress(index, fileData.uploadedChunks / fileData.totalChunks);
            }

            // Step 3: Complete upload
            await axios.post(`/upload/${fileData.sessionId}/complete`, {
                use_queue: true
            });
            fileData.status = 'completed';
            displaySelectedFiles();
        }

        // Poll server for processing status (dummy implementation)
        async function pollProcessingStatus(filename) {
            // Simulate processing delay
            return new Promise(resolve => setTimeout(resolve, 1000));
        }

        // Resume uploads for failed/incomplete files
        function resumeUploads() {
            selectedFiles.forEach((fileData, i) => {
                if (fileData.status === 'failed' || fileData.status === 'pending' || fileData.status ===
                    'uploading') {
                    fileData.uploadedChunks = fileData.uploadedChunks || 0;
                }
            });
            startBatchUpload();
        }

        // Clear all selected files
        function clearFiles() {
            selectedFiles = [];
            displaySelectedFiles();
            fileInfo.style.display = 'none';
            clearBtn.style.display = 'none';
            progressContainer.style.display = 'none';
            result.innerHTML = '';
            attachSection.style.display = 'none';
        }

        // Show result message
        function showResult(message, type = 'info') {
            result.innerHTML = `<div class="result ${type}">${message}</div>`;
        }

        // Format file size
        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        // Update file progress bar
        function updateFileProgress(index, percent) {
            const fileCard = filesGrid.querySelector(`[data-index="${index}"]`);
            if (!fileCard) return;
            const progressBar = fileCard.querySelector('.progress-bar');
            const progressText = fileCard.querySelector('.progress-text');
            const progressDiv = fileCard.querySelector('.file-progress');
            progressDiv.style.display = 'block';
            progressBar.style.width = (percent * 100).toFixed(0) + '%';
            progressText.textContent = (percent * 100).toFixed(0) + '%';
        }

        // Update overall progress bar
        function updateOverallProgress() {
            let total = 0,
                uploaded = 0;
            selectedFiles.forEach(f => {
                total += f.totalChunks;
                uploaded += f.uploadedChunks || 0;
            });
            const percent = total ? (uploaded / total) : 0;
            progressBar.style.width = (percent * 100).toFixed(0) + '%';
            progressText.textContent = (percent * 100).toFixed(0) + '%';
        }

    </script>


@endsection
