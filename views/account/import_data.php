<?php
/**
 * Data Import Page
 * Multi-step wizard for importing backup data
 */

$step = $Model->step ?? 'upload';
$error = $Model->error ?? null;
$modules = $Model->modules ?? [];
$profileFields = $Model->profile_fields ?? [];
$exportDate = $Model->export_date ?? '';
$imported = $Model->imported ?? [];
$errors = $Model->errors ?? [];
$success = $Model->success ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data - Routina</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --space-dark: #0a0a1a;
            --space-darker: #050510;
            --nebula-purple: #667eea;
            --nebula-pink: #764ba2;
            --star-white: #ffffff;
            --cosmic-blue: #4facfe;
            --success-green: #2ecc71;
        }
        
        body {
            background: linear-gradient(135deg, var(--space-dark) 0%, var(--space-darker) 100%);
            min-height: 100vh;
            color: var(--star-white);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 2rem;
        }
        
        .import-container {
            max-width: 700px;
            margin: 0 auto;
        }
        
        .import-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 2rem;
            backdrop-filter: blur(10px);
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            opacity: 0.4;
        }
        
        .step.active {
            opacity: 1;
        }
        
        .step.complete {
            opacity: 0.7;
        }
        
        .step-number {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        .step.active .step-number {
            background: linear-gradient(135deg, var(--nebula-purple), var(--nebula-pink));
        }
        
        .step.complete .step-number {
            background: var(--success-green);
        }
        
        .step-label {
            font-size: 0.875rem;
        }
        
        .upload-zone {
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 3rem 2rem;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .upload-zone:hover, .upload-zone.dragover {
            border-color: var(--nebula-purple);
            background: rgba(102, 126, 234, 0.1);
        }
        
        .upload-zone i {
            font-size: 3rem;
            color: var(--nebula-purple);
            margin-bottom: 1rem;
        }
        
        .form-control, .form-control:focus {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--nebula-purple) 0%, var(--nebula-pink) 100%);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 25px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .module-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .module-card:hover {
            background: rgba(255, 255, 255, 0.08);
        }
        
        .module-card.selected {
            border-color: var(--nebula-purple);
            background: rgba(102, 126, 234, 0.15);
        }
        
        .module-card input[type="checkbox"] {
            width: 1.25rem;
            height: 1.25rem;
            accent-color: var(--nebula-purple);
        }
        
        .field-list {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .field-item {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .field-item:last-child {
            border-bottom: none;
        }
        
        .field-item input[type="checkbox"] {
            margin-right: 0.75rem;
            accent-color: var(--nebula-purple);
        }
        
        .field-value {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.875rem;
            margin-left: auto;
        }
        
        .result-item {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        
        .result-item.success {
            border-left: 3px solid var(--success-green);
        }
        
        .result-item.error {
            border-left: 3px solid #e74c3c;
        }
        
        .result-count {
            margin-left: auto;
            background: rgba(255, 255, 255, 0.1);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
        }
        
        .alert-error {
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid rgba(231, 76, 60, 0.4);
            color: #fff;
            border-radius: 8px;
            padding: 1rem;
        }
    </style>
</head>
<body>
    <div class="import-container">
        <div class="text-center mb-4">
            <h2><i class="bi bi-cloud-upload me-2"></i>Import Data</h2>
            <p class="text-muted">Restore your data from an encrypted backup</p>
        </div>
        
        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step <?php echo $step === 'upload' ? 'active' : ($step !== 'upload' ? 'complete' : ''); ?>">
                <div class="step-number">1</div>
                <div class="step-label">Upload</div>
            </div>
            <div class="step <?php echo $step === 'select_modules' ? 'active' : ($step === 'complete' ? 'complete' : ''); ?>">
                <div class="step-number">2</div>
                <div class="step-label">Select</div>
            </div>
            <div class="step <?php echo $step === 'complete' ? 'active' : ''; ?>">
                <div class="step-number">3</div>
                <div class="step-label">Complete</div>
            </div>
        </div>
        
        <div class="import-card">
            <?php if ($error): ?>
                <div class="alert-error mb-4">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($step === 'upload'): ?>
                <!-- Step 1: Upload Backup File -->
                <form method="POST" action="/profile/import" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    
                    <div class="upload-zone" onclick="document.getElementById('backup_file').click()">
                        <i class="bi bi-file-earmark-lock"></i>
                        <h4>Select Backup File</h4>
                        <p class="text-muted mb-0">Click to browse or drag and drop your .rtnbak file</p>
                        <p class="small text-muted" id="file-name"></p>
                    </div>
                    
                    <input type="file" id="backup_file" name="backup_file" accept=".rtnbak,.json" style="display: none;" onchange="updateFileName(this)">
                    
                    <div class="mt-4">
                        <label class="form-label">Recovery Key</label>
                        <input type="text" name="recovery_key" class="form-control" 
                               placeholder="XXXX-XXXX-XXXX-XXXX-XXXX-XXXX" 
                               style="font-family: monospace; letter-spacing: 2px;"
                               required>
                        <div class="form-text text-muted">Enter the recovery key you saved when creating the backup</div>
                    </div>
                    
                    <div class="d-flex gap-3 mt-4">
                        <a href="/profile?section=profile&mode=edit" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-unlock me-2"></i>Decrypt & Continue
                        </button>
                    </div>
                </form>
                
            <?php elseif ($step === 'select_modules'): ?>
                <!-- Step 2: Select Modules and Fields -->
                <form method="POST" action="/profile/import/execute">
                    <?php echo csrf_field(); ?>
                    
                    <?php if ($exportDate): ?>
                        <p class="text-muted mb-4">
                            <i class="bi bi-calendar me-2"></i>
                            Backup created: <?php echo htmlspecialchars(date('F j, Y \a\t g:i A', strtotime($exportDate))); ?>
                        </p>
                    <?php endif; ?>
                    
                    <h5 class="mb-3">Select modules to import:</h5>
                    
                    <?php foreach ($modules as $key => $module): ?>
                        <div class="module-card" id="module-<?php echo $key; ?>">
                            <div class="d-flex align-items-center">
                                <input type="checkbox" name="modules[]" value="<?php echo $key; ?>" 
                                       id="mod-<?php echo $key; ?>" 
                                       onchange="toggleModule('<?php echo $key; ?>')"
                                       <?php echo $key !== 'buzz_requests' ? 'checked' : ''; ?>>
                                <label for="mod-<?php echo $key; ?>" class="ms-3 flex-grow-1" style="cursor: pointer;">
                                    <strong><?php echo htmlspecialchars($module['label']); ?></strong>
                                    <span class="text-muted ms-2">(<?php echo (int)$module['count']; ?> items)</span>
                                </label>
                            </div>
                            
                            <?php if ($key === 'profile' && !empty($profileFields)): ?>
                                <div class="field-list" id="profile-fields">
                                    <div class="d-flex justify-content-between mb-2">
                                        <small class="text-muted">Select fields to import:</small>
                                        <div>
                                            <a href="#" onclick="selectAllFields(true); return false;" class="small me-2">Select all</a>
                                            <a href="#" onclick="selectAllFields(false); return false;" class="small">Deselect all</a>
                                        </div>
                                    </div>
                                    <?php foreach ($profileFields as $fieldKey => $field): ?>
                                        <div class="field-item">
                                            <input type="checkbox" name="profile_fields[]" 
                                                   value="<?php echo $fieldKey; ?>" 
                                                   id="field-<?php echo $fieldKey; ?>"
                                                   class="profile-field-checkbox"
                                                   checked>
                                            <label for="field-<?php echo $fieldKey; ?>" style="cursor: pointer;">
                                                <?php echo htmlspecialchars($field['label']); ?>
                                            </label>
                                            <span class="field-value"><?php echo htmlspecialchars($field['display']); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($key === 'family_members'): ?>
                                <small class="text-muted d-block mt-2">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Family member links to other user accounts will not be restored.
                                </small>
                            <?php endif; ?>
                            
                            <?php if ($key === 'buzz_requests'): ?>
                                <small class="text-muted d-block mt-2">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Buzz requests cannot be imported as they involve other users.
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="alert alert-warning mt-4" style="background: rgba(255, 193, 7, 0.1); border-color: rgba(255, 193, 7, 0.3); color: #ffc107;">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>Note:</strong> Importing will add data to your account. Existing data will not be deleted or overwritten.
                    </div>
                    
                    <div class="d-flex gap-3 mt-4">
                        <a href="/profile/import" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i>Back
                        </a>
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-check-lg me-2"></i>Import Selected Data
                        </button>
                    </div>
                </form>
                
            <?php elseif ($step === 'complete'): ?>
                <!-- Step 3: Import Complete -->
                <div class="text-center mb-4">
                    <?php if ($success): ?>
                        <i class="bi bi-check-circle-fill" style="font-size: 4rem; color: var(--success-green);"></i>
                        <h4 class="mt-3">Import Complete!</h4>
                        <p class="text-muted">Your data has been successfully imported.</p>
                    <?php else: ?>
                        <i class="bi bi-exclamation-circle-fill" style="font-size: 4rem; color: #e74c3c;"></i>
                        <h4 class="mt-3">Import Completed with Errors</h4>
                        <p class="text-muted">Some data could not be imported.</p>
                    <?php endif; ?>
                </div>
                
                <h5 class="mb-3">Import Summary:</h5>
                
                <?php foreach ($imported as $module => $count): ?>
                    <div class="result-item success">
                        <i class="bi bi-check-circle me-3" style="color: var(--success-green);"></i>
                        <span><?php echo htmlspecialchars($modules[$module]['label'] ?? ucfirst($module)); ?></span>
                        <span class="result-count"><?php echo (int)$count; ?> items</span>
                    </div>
                <?php endforeach; ?>
                
                <?php foreach ($errors as $module => $errorMsg): ?>
                    <div class="result-item error">
                        <i class="bi bi-x-circle me-3" style="color: #e74c3c;"></i>
                        <span><?php echo htmlspecialchars($modules[$module]['label'] ?? ucfirst($module)); ?></span>
                        <span class="text-muted ms-auto small"><?php echo htmlspecialchars($errorMsg); ?></span>
                    </div>
                <?php endforeach; ?>
                
                <div class="d-flex gap-3 mt-4 justify-content-center">
                    <a href="/dashboard" class="btn btn-primary">
                        <i class="bi bi-house me-2"></i>Go to Dashboard
                    </a>
                    <a href="/profile" class="btn btn-outline-light">
                        <i class="bi bi-person me-2"></i>View Profile
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-4">
            <p class="small text-muted">
                <i class="bi bi-shield-lock me-1"></i>
                Your data is decrypted locally and securely imported.
            </p>
        </div>
    </div>
    
    <script>
        // Drag and drop handling
        const uploadZone = document.querySelector('.upload-zone');
        if (uploadZone) {
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(event => {
                uploadZone.addEventListener(event, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                });
            });
            
            ['dragenter', 'dragover'].forEach(event => {
                uploadZone.addEventListener(event, () => uploadZone.classList.add('dragover'));
            });
            
            ['dragleave', 'drop'].forEach(event => {
                uploadZone.addEventListener(event, () => uploadZone.classList.remove('dragover'));
            });
            
            uploadZone.addEventListener('drop', (e) => {
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    document.getElementById('backup_file').files = files;
                    updateFileName(document.getElementById('backup_file'));
                }
            });
        }
        
        function updateFileName(input) {
            const fileName = input.files[0]?.name || '';
            document.getElementById('file-name').textContent = fileName ? 'Selected: ' + fileName : '';
        }
        
        function toggleModule(key) {
            const card = document.getElementById('module-' + key);
            const checkbox = document.getElementById('mod-' + key);
            
            if (checkbox.checked) {
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
            
            // Handle profile fields visibility
            if (key === 'profile') {
                const fields = document.getElementById('profile-fields');
                if (fields) {
                    fields.style.display = checkbox.checked ? 'block' : 'none';
                }
            }
        }
        
        function selectAllFields(select) {
            document.querySelectorAll('.profile-field-checkbox').forEach(cb => {
                cb.checked = select;
            });
        }
        
        // Initialize selected state
        document.querySelectorAll('input[name="modules[]"]:checked').forEach(cb => {
            const key = cb.value;
            document.getElementById('module-' + key)?.classList.add('selected');
        });
    </script>
</body>
</html>
