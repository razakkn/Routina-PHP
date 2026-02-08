<?php
/**
 * Backup Recovery Key Display Page
 * Shows the recovery key before allowing download of encrypted backup
 */

$recoveryKey = $recovery_key ?? ($Model->recovery_key ?? '');
$filename = $filename ?? ($Model->filename ?? 'routina-backup.rtnbak');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Recovery Key - Routina</title>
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
        }
        
        body {
            background: linear-gradient(135deg, var(--space-dark) 0%, var(--space-darker) 100%);
            min-height: 100vh;
            color: var(--star-white);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 2rem;
        }
        
        .key-container {
            max-width: 600px;
            margin: 0 auto;
            padding-top: 2rem;
        }
        
        .key-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 2rem;
            backdrop-filter: blur(10px);
        }
        
        .key-icon {
            font-size: 4rem;
            color: var(--nebula-purple);
            margin-bottom: 1rem;
        }
        
        .recovery-key {
            font-family: 'Courier New', monospace;
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 2px;
            background: rgba(102, 126, 234, 0.2);
            border: 2px dashed var(--nebula-purple);
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            margin: 1.5rem 0;
            word-break: break-all;
            user-select: all;
        }
        
        .warning-box {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 8px;
            padding: 1rem;
            margin: 1.5rem 0;
        }
        
        .warning-box i {
            color: #ffc107;
        }
        
        .btn-download {
            background: linear-gradient(135deg, var(--nebula-purple) 0%, var(--nebula-pink) 100%);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            color: white;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .btn-copy {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-copy:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .checklist {
            list-style: none;
            padding: 0;
            margin: 1.5rem 0;
        }
        
        .checklist li {
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .checklist input[type="checkbox"] {
            width: 1.25rem;
            height: 1.25rem;
            accent-color: var(--nebula-purple);
        }
        
        #download-btn {
            opacity: 0.5;
            pointer-events: none;
        }
        
        #download-btn.enabled {
            opacity: 1;
            pointer-events: auto;
        }
    </style>
</head>
<body>
    <div class="key-container">
        <div class="key-card text-center">
            <i class="bi bi-key-fill key-icon"></i>
            <h2>Your Recovery Key</h2>
            <p class="text-muted">Save this key in a secure location. You'll need it to restore your data.</p>
            
            <div class="recovery-key" id="recovery-key">
                <?php echo htmlspecialchars($recoveryKey); ?>
            </div>
            
            <button class="btn btn-copy mb-3" onclick="copyKey()">
                <i class="bi bi-clipboard me-2"></i>Copy to Clipboard
            </button>
            
            <div class="warning-box text-start">
                <p class="mb-2"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Important!</strong></p>
                <ul class="mb-0 small">
                    <li>This key is shown only once and cannot be recovered.</li>
                    <li>Without this key, your backup file cannot be decrypted.</li>
                    <li>Store it separately from your backup file for security.</li>
                    <li>Consider writing it down or saving it in a password manager.</li>
                </ul>
            </div>
            
            <div class="text-start">
                <p class="mb-2"><strong>Before downloading, confirm:</strong></p>
                <ul class="checklist">
                    <li>
                        <input type="checkbox" id="check1" onchange="updateDownloadButton()">
                        <label for="check1">I have saved my recovery key in a secure location</label>
                    </li>
                    <li>
                        <input type="checkbox" id="check2" onchange="updateDownloadButton()">
                        <label for="check2">I understand I cannot recover my backup without this key</label>
                    </li>
                </ul>
            </div>
            
            <div class="d-flex gap-3 justify-content-center mt-4">
                <a href="/profile?section=profile&mode=edit" class="btn btn-outline-light">
                    <i class="bi bi-arrow-left me-2"></i>Cancel
                </a>
                <a href="/profile/backup-download" id="download-btn" class="btn btn-download">
                    <i class="bi bi-download me-2"></i>Download Backup
                </a>
            </div>
            
        </div>
        
        <div class="text-center mt-4">
            <p class="small text-muted">
                <i class="bi bi-shield-lock me-1"></i>
                Your backup is encrypted with AES-256-GCM encryption.
            </p>
        </div>
    </div>
    
    <script>
        function copyKey() {
            const key = document.getElementById('recovery-key').textContent.trim();
            navigator.clipboard.writeText(key).then(() => {
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check me-2"></i>Copied!';
                setTimeout(() => {
                    btn.innerHTML = originalText;
                }, 2000);
            });
        }
        
        function updateDownloadButton() {
            const check1 = document.getElementById('check1').checked;
            const check2 = document.getElementById('check2').checked;
            const btn = document.getElementById('download-btn');
            
            if (check1 && check2) {
                btn.classList.add('enabled');
            } else {
                btn.classList.remove('enabled');
            }
        }
    </script>
</body>
</html>
