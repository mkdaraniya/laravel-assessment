@extends('layouts.app')

@section('title', 'Bulk Import Users')

@section('head')
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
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
            border-color: #3b82f6;
            background: #eff6ff;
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
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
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
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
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

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #3b82f6;
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sample-section {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border: 1px solid #f59e0b;
        }

        .file-info {
            background: white;
            padding: 25px;
            margin: 15px 0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .file-info h4 {
            margin: 0 0 15px;
            color: #1f2937;
        }

        .recent-imports {
            margin-top: 40px;
        }

        .import-card {
            background: white;
            padding: 20px;
            margin: 15px 0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #3b82f6;
        }

        .import-card.failed {
            border-left-color: #ef4444;
        }

        .import-card.completed {
            border-left-color: #10b981;
        }

        .import-card.processing {
            border-left-color: #f59e0b;
        }

        .import-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .import-filename {
            font-weight: 600;
            color: #1f2937;
        }

        .import-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .import-status.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .import-status.processing {
            background: #fef3c7;
            color: #92400e;
        }

        .import-status.completed {
            background: #d1fae5;
            color: #047857;
        }

        .import-status.failed {
            background: #fee2e2;
            color: #dc2626;
        }

        .import-stats {
            font-size: 14px;
            color: #6b7280;
        }

        .import-time {
            font-size: 14px;
            color: #9ca3af;
        }

        .polling-status {
            background: #eff6ff;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            color: #1e40af;
            font-weight: 500;
        }
    </style>
@endsection

@section('content')
    <div class="container">
        <div class="header">
            <h1>🚀 Bulk Import Users from CSV</h1>
            <p>Import large CSV files with up to 10,000+ user records. Supports background processing for optimal
                performance.</p>
        </div>

        <div class="sample-section">
            <h3>📥 Download Sample CSV Template</h3>
            <p>Get started with our sample CSV template that includes proper column headers and example data.</p>
            <button class="btn btn-secondary" onclick="downloadSampleCsv()">
                📋 Download Sample CSV
            </button>
        </div>

        <div class="upload-area" id="dropArea">
            <h3>📁 Select Your CSV File</h3>
            <p>Drag and drop your CSV file here or click to browse</p>
            <p style="font-size: 12px;">Supports files up to 50MB • CSV format only</p>
            <input type="file" id="csvFile" accept=".csv,.txt" style="display: none;">
            <button type="button" class="btn" onclick="document.getElementById('csvFile').click()">
                📂 Browse Files
            </button>
        </div>

        <div id="fileInfo" style="display: none;" class="file-info">
            <h4>📄 File Information</h4>
            <p><strong>Filename:</strong> <span id="fileName"></span></p>
            <p><strong>Size:</strong> <span id="fileSize"></span></p>

            <button id="uploadBtn" class="btn" onclick="startImport()">
                🚀 Start Import
            </button>
        </div>

        <div id="progressContainer" class="progress-container" style="display: none;">
            <h4>Import Progress</h4>
            <div class="progress">
                <div class="progress-bar" id="progressBar"></div>
            </div>
            <div class="progress-text" id="progressText">0%</div>
        </div>

        <div class="polling-status" id="pollingStatus" style="display: none;"></div>

        <div id="result"></div>

        @if ($recentImports && $recentImports->count() > 0)
            <div class="recent-imports">
                <h3>📋 Recent Import History</h3>
                @foreach ($recentImports as $import)
                    <div class="import-card {{ $import->status }}">
                        <div class="import-header">
                            <div>
                                <div class="import-filename">{{ $import->filename }}</div>
                                <div class="import-stats">
                                    @if ($import->total_rows > 0)
                                        Total: {{ number_format($import->total_rows) }} |
                                        Imported: {{ number_format($import->imported_rows) }} |
                                        Updated: {{ number_format($import->updated_rows) }} |
                                        Invalid: {{ number_format($import->invalid_rows) }} |
                                        Duplicates: {{ number_format($import->duplicate_rows) }}
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div class="import-status {{ $import->status }}">{{ ucfirst($import->status) }}</div>
                                <div class="import-time">{{ $import->created_at->diffForHumans() }}</div>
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

        // Global variables for CSV
        let selectedFile = null;
        let currentImportLogId = null;
        let pollingInterval = null;

        // DOM elements for CSV
        const dropArea = document.getElementById('dropArea');
        const fileInput = document.getElementById('csvFile');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const uploadBtn = document.getElementById('uploadBtn');
        const progressContainer = document.getElementById('progressContainer');
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const pollingStatus = document.getElementById('pollingStatus');
        const result = document.getElementById('result');

        // Drag and drop functionality for CSV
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
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelect(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelect(e.target.files[0]);
            }
        });

        function handleFileSelect(file) {
            if (!file.name.toLowerCase().endsWith('.csv') && !file.name.toLowerCase().endsWith('.txt')) {
                showResult('❌ Please select a CSV file (.csv or .txt extension)', 'error');
                return;
            }

            if (file.size > 52428800) { // 50MB limit
                showResult('❌ File too large. Maximum size is 50MB', 'error');
                return;
            }

            selectedFile = file;
            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);
            fileInfo.style.display = 'block';
            result.innerHTML = '';
        }

        async function startImport() {
            if (!selectedFile) {
                showResult('❌ Please select a CSV file first', 'error');
                return;
            }

            uploadBtn.disabled = true;
            progressContainer.style.display = 'block';
            progressBar.style.width = '0%';
            progressText.textContent = '0%';
            result.innerHTML = '';

            const formData = new FormData();
            formData.append('csv_file', selectedFile);

            try {
                const response = await axios.post('/import/users', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    },
                    onUploadProgress: (progressEvent) => {
                        const percentCompleted = Math.round((progressEvent.loaded * 100) / progressEvent
                            .total);
                        progressBar.style.width = percentCompleted + '%';
                        progressText.textContent = percentCompleted + '%';
                    }
                });

                if (response.data.success) {
                    currentImportLogId = response.data.data.import_log_id;
                    showResult('✅ Import queued for background processing!', 'info');
                    startStatusPolling();
                } else {
                    // Parse backend validation errors
                    let errorHtml = '';
                    if (response.data.errors) {
                        for (const field in response.data.errors) {
                            errorHtml += response.data.errors[field].map(msg => `<li>${field}: ${msg}</li>`).join('');
                        }
                    }
                    showResult(`❌ Import failed:<ul>${errorHtml}</ul>`, 'error');
                }

            } catch (error) {
                let errorMsg = 'Unknown error occurred';
                if (error.response?.data?.errors) {
                    // Backend validation errors
                    errorMsg = '<ul>';
                    for (const field in error.response.data.errors) {
                        errorMsg += error.response.data.errors[field].map(msg => `<li>${field}: ${msg}</li>`).join('');
                    }
                    errorMsg += '</ul>';
                } else if (error.response?.data?.message) {
                    errorMsg = error.response.data.message;
                } else if (error.message) {
                    errorMsg = error.message;
                }

                showResult(`❌ Import failed: ${errorMsg}`, 'error');
            } finally {
                uploadBtn.disabled = false;
            }
        }

        function startStatusPolling() {
            if (!currentImportLogId) return;

            pollingStatus.style.display = 'block';
            pollingStatus.textContent = '🔄 Processing import in background...';

            pollingInterval = setInterval(async () => {
                try {
                    const response = await axios.get(`/import/status/${currentImportLogId}`);

                    if (response.data.success) {
                        const data = response.data.data;

                        // Update polling status
                        const processedCount = (data.imported_rows || 0) + (data.updated_rows || 0);
                        const totalCount = data.total_rows || 0;
                        const progress = totalCount > 0 ? Math.round((processedCount / totalCount) * 100) : 0;

                        pollingStatus.textContent =
                            `📊 Status: ${data.status} | Progress: ${progress}% | Processed: ${processedCount.toLocaleString()}/${totalCount.toLocaleString()}`;

                        // Update progress bar
                        if (totalCount > 0) {
                            progressBar.style.width = progress + '%';
                            progressText.textContent = progress + '%';
                        }

                        if (data.status === 'completed') {
                            clearInterval(pollingInterval);
                            pollingStatus.style.display = 'none';
                            progressContainer.style.display = 'none';
                            showImportResults({
                                total: data.total_rows,
                                imported: data.imported_rows,
                                updated: data.updated_rows,
                                invalid: data.invalid_rows,
                                duplicates: data.duplicate_rows,
                                errors: data.errors || []
                            });
                        } else if (data.status === 'failed') {
                            clearInterval(pollingInterval);
                            pollingStatus.style.display = 'none';
                            progressContainer.style.display = 'none';
                            const errorMsg = data.errors && data.errors.length > 0 ? data.errors.join(', ') :
                                'Unknown error occurred';
                            showResult('❌ Import failed: ' + errorMsg, 'error');
                        }
                    }
                } catch (error) {
                    console.error('Polling error:', error);
                }
            }, 3000); // Poll every 3 seconds
        }

        function showImportResults(data) {
            const html = `
                <div class="result success">
                    <h3>✅ Import Completed Successfully!</h3>
                    <p>Your CSV file has been processed with the following results:</p>
                    <div class="stats">
                        <div class="stat-card">
                            <span class="stat-number">${(data.total || 0).toLocaleString()}</span>
                            <div class="stat-label">Total Rows</div>
                        </div>
                        <div class="stat-card">
                            <span class="stat-number">${(data.imported || 0).toLocaleString()}</span>
                            <div class="stat-label">New Users</div>
                        </div>
                        <div class="stat-card">
                            <span class="stat-number">${(data.updated || 0).toLocaleString()}</span>
                            <div class="stat-label">Updated Users</div>
                        </div>
                        <div class="stat-card">
                            <span class="stat-number">${(data.invalid || 0).toLocaleString()}</span>
                            <div class="stat-label">Invalid Rows</div>
                        </div>
                        <div class="stat-card">
                            <span class="stat-number">${(data.duplicates || 0).toLocaleString()}</span>
                            <div class="stat-label">Duplicates</div>
                        </div>
                    </div>
                    ${data.errors && data.errors.length > 0 ?
                        '<div style="margin-top: 20px;"><h4>⚠️ Sample Errors (first 10):</h4><ul style="max-height: 200px; overflow-y: auto;">' +
                        data.errors.slice(0, 10).map(error => '<li style="margin: 5px 0;">' + error + '</li>').join('') +
                        '</ul></div>' : ''}
                </div>
            `;
            result.innerHTML = html;
        }

        function showResult(message, type) {
            result.innerHTML = `<div class="result ${type}">${message}</div>`;
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        async function downloadSampleCsv() {
            try {
                const response = await axios.get('/import/sample-csv', {
                    responseType: 'blob'
                });

                const blob = new Blob([response.data], {
                    type: 'text/csv'
                });
                const url = window.URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = 'sample_users_import.csv';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                window.URL.revokeObjectURL(url);

                showResult('📥 Sample CSV downloaded successfully! Use this template for your imports.', 'info');
            } catch (error) {
                const errorMsg = error.response?.data?.message || error.message || 'Download failed';
                showResult('❌ Failed to download sample CSV: ' + errorMsg, 'error');
            }
        }

        // Cleanup polling on page unload
        window.addEventListener('beforeunload', () => {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }
        });
    </script>

@endsection
