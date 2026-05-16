<?php
// views/account/restore_offer.php - Offer to restore account during registration
// Standalone page with space theme

$email = $email ?? '';
$displayName = $display_name ?? 'User';
$routinaId = $routina_id ?? '';
$daysRemaining = $days_remaining ?? 30;
$deletionDate = $deletion_date ?? '';
$errorMsg = $error ?? null;

// Format the deletion date nicely
$formattedDate = '';
if ($deletionDate) {
    $formattedDate = date('F j, Y', strtotime($deletionDate));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Restore Your Account - Routina</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <style>
        :root {
            color-scheme: dark;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            overflow-x: hidden;
            overflow-y: auto;
            display: flex;
            justify-content: center;
            align-items: center;
            background: radial-gradient(circle at top, #050a1f 0%, #030816 55%, #01010b 100%);
            font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
            color: #e6f1ff;
            padding: 20px 20px 40px;
        }

        /* Starry background */
        .stars {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }

        .stars-layer-1 {
            background-image:
                radial-gradient(2px 2px at 20px 30px, rgba(120,190,255,.6), transparent),
                radial-gradient(2px 2px at 40px 70px, rgba(255,255,255,.5), transparent),
                radial-gradient(1px 1px at 90px 40px, rgba(255,255,255,.4), transparent),
                radial-gradient(2px 2px at 130px 80px, rgba(180,240,255,.5), transparent),
                radial-gradient(1px 1px at 160px 120px, rgba(255,255,255,.4), transparent);
            background-size: 200px 150px;
            animation: star-twinkle 4s ease-in-out infinite alternate;
        }

        .stars-layer-2 {
            background-image:
                radial-gradient(1px 1px at 50px 50px, rgba(255,255,255,.35), transparent),
                radial-gradient(1px 1px at 100px 100px, rgba(180,220,255,.35), transparent),
                radial-gradient(2px 2px at 150px 30px, rgba(200,230,255,.4), transparent),
                radial-gradient(1px 1px at 180px 140px, rgba(255,255,255,.3), transparent);
            background-size: 250px 180px;
            animation: star-drift 60s linear infinite;
        }

        @keyframes star-twinkle {
            from { opacity: 0.5; }
            to { opacity: 1; }
        }

        @keyframes star-drift {
            from { transform: translate3d(0,0,0); }
            to { transform: translate3d(-100px, 50px, 0); }
        }

        .panel {
            position: relative;
            z-index: 3;
            width: min(92vw, 500px);
            padding: 2.5rem 2.2rem;
            border-radius: 28px;
            background: linear-gradient(160deg, rgba(10, 20, 46, 0.92) 0%, rgba(7, 15, 36, 0.78) 100%);
            border: 1px solid rgba(40, 167, 69, 0.5);
            box-shadow: 0 28px 80px rgba(40, 167, 69, 0.25), inset 0 0 60px rgba(40, 167, 69, 0.08);
            text-align: center;
            animation: panel-appear 0.8s ease forwards;
        }

        @keyframes panel-appear {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .emoji {
            font-size: 56px;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 20px rgba(40, 167, 69, 0.4));
        }

        .title {
            font-size: clamp(1.5rem, 4vw, 1.8rem);
            font-weight: 700;
            color: #7dffb3;
            margin-bottom: 8px;
        }

        .lead-text {
            font-size: 1rem;
            color: #b8caf9;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .user-info {
            background: rgba(40, 167, 69, 0.15);
            border: 1px solid rgba(40, 167, 69, 0.3);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 20px;
            text-align: left;
        }

        .user-info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(40, 167, 69, 0.2);
        }

        .user-info-row:last-child {
            border-bottom: none;
        }

        .user-info-label {
            color: #7dffb3;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .user-info-value {
            color: #e6f1ff;
            font-size: 0.9rem;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .warning-box {
            background: rgba(255, 193, 7, 0.15);
            border: 1px solid rgba(255, 193, 7, 0.35);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 24px;
            font-size: 0.9rem;
            color: #ffe066;
            text-align: left;
        }

        .warning-box strong {
            color: #fff;
        }

        .error-box {
            background: rgba(220, 53, 69, 0.15);
            border: 1px solid rgba(220, 53, 69, 0.35);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: #ff8a8a;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-label {
            display: block;
            font-size: 0.9rem;
            font-weight: 500;
            color: #a8c8ff;
            margin-bottom: 8px;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid rgba(118, 190, 255, 0.3);
            background: rgba(10, 20, 50, 0.6);
            color: #e6f1ff;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-input:focus {
            outline: none;
            border-color: rgba(40, 167, 69, 0.6);
            box-shadow: 0 0 20px rgba(40, 167, 69, 0.2);
        }

        .form-input::placeholder {
            color: #6b7fa8;
        }

        .form-hint {
            font-size: 0.8rem;
            color: #6b7fa8;
            margin-top: 6px;
        }

        .btn-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 24px;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            border: none;
            border-radius: 14px;
            padding: 14px 24px;
            font-size: 1rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
        }

        .btn-restore {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: #fff;
            box-shadow: 0 16px 40px rgba(40, 167, 69, 0.4);
        }

        .btn-restore:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 50px rgba(40, 167, 69, 0.5);
        }

        .btn-new {
            background: transparent;
            color: #8aaeff;
            border: 1px solid rgba(118, 190, 255, 0.3);
            box-shadow: none;
        }

        .btn-new:hover {
            background: rgba(118, 190, 255, 0.1);
            border-color: rgba(118, 190, 255, 0.5);
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
            color: #6b7fa8;
            font-size: 0.85rem;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(118, 190, 255, 0.2);
        }

        .divider::before {
            margin-right: 12px;
        }

        .divider::after {
            margin-left: 12px;
        }

        .back-link {
            margin-top: 20px;
        }

        .back-link a {
            color: #6b7fa8;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
        }

        .back-link a:hover {
            color: #a8c8ff;
        }

        @media (max-width: 576px) {
            .panel {
                padding: 2rem 1.5rem;
                border-radius: 24px;
            }
            
            .emoji {
                font-size: 48px;
            }
        }
    </style>
</head>
<body>
    <!-- Starry background layers -->
    <div class="stars stars-layer-1"></div>
    <div class="stars stars-layer-2"></div>

    <div class="panel">
        <div class="emoji">🔄</div>
        <h1 class="title">Welcome Back!</h1>
        <p class="lead-text">
            We found an account scheduled for deletion with this email. Would you like to restore it?
        </p>

        <div class="user-info">
            <div class="user-info-row">
                <span class="user-info-label">Email</span>
                <span class="user-info-value"><?= htmlspecialchars($email) ?></span>
            </div>
            <?php if ($displayName): ?>
            <div class="user-info-row">
                <span class="user-info-label">Name</span>
                <span class="user-info-value"><?= htmlspecialchars($displayName) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($routinaId): ?>
            <div class="user-info-row">
                <span class="user-info-label">Routina ID</span>
                <span class="user-info-value">@<?= htmlspecialchars($routinaId) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="warning-box">
            ⏰ <strong>Time remaining:</strong> <?= $daysRemaining ?> days until permanent deletion
            <?php if ($formattedDate): ?>
            <br><small>Scheduled for: <?= htmlspecialchars($formattedDate) ?></small>
            <?php endif; ?>
        </div>

        <?php if ($errorMsg): ?>
        <div class="error-box">
            ❌ <?= htmlspecialchars($errorMsg) ?>
        </div>
        <?php endif; ?>

        <form method="post" action="/register/restore-offer">
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label class="form-label">Enter your password to restore</label>
                <input type="password" 
                       name="password" 
                       class="form-input" 
                       placeholder="Your previous password"
                       autocomplete="current-password" />
                <div class="form-hint">If you signed up with Google only, leave this blank.</div>
            </div>

            <div class="btn-group">
                <button type="submit" name="action" value="restore" class="btn btn-restore">
                    ✨ Restore My Account
                </button>
            </div>

            <div class="divider">or</div>

            <div class="btn-group">
                <button type="submit" name="action" value="new_account" class="btn btn-new">
                    Create New Account Instead
                </button>
            </div>
        </form>
        
        <div style="margin-top: 24px; padding: 16px; background: rgba(102, 126, 234, 0.1); border-radius: 12px; border: 1px solid rgba(102, 126, 234, 0.3);">
            <p style="font-size: 0.85rem; color: #a8c8ff; margin: 0;">
                <strong>💡 Have an encrypted backup?</strong><br>
                <span style="color: #6b7fa8;">If you downloaded an encrypted backup before deleting, you can import your data after creating a new account.</span>
            </p>
        </div>

        <div class="back-link">
            <a href="/login">← Back to Login</a>
        </div>
    </div>
</body>
</html>
