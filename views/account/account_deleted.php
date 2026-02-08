<?php
// views/account/account_deleted.php - Standalone page with space theme (user is logged out)

$isScheduled = isset($_GET['scheduled']) && $_GET['scheduled'] === '1';
$deletionDate = isset($_GET['date']) ? htmlspecialchars($_GET['date']) : null;
$isRestored = isset($restored) && $restored === true;
$errorMsg = isset($error) ? htmlspecialchars($error) : null;
$restoredName = isset($display_name) ? htmlspecialchars($display_name) : 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php 
        if ($isRestored) echo 'Account Restored';
        elseif ($errorMsg) echo 'Error';
        elseif ($isScheduled) echo 'Deletion Scheduled';
        else echo 'Account Deleted';
    ?> - Routina</title>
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
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            background: radial-gradient(circle at top, #050a1f 0%, #030816 55%, #01010b 100%);
            font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
            color: #e6f1ff;
        }

        body::selection {
            background: rgba(118, 190, 255, 0.35);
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

        .stars-layer-3 {
            background-image:
                radial-gradient(1px 1px at 30px 80px, rgba(100,180,255,.3), transparent),
                radial-gradient(1px 1px at 80px 20px, rgba(255,255,255,.25), transparent),
                radial-gradient(1px 1px at 120px 110px, rgba(200,220,255,.3), transparent);
            background-size: 180px 120px;
            animation: star-drift 80s linear infinite reverse;
        }

        @keyframes star-twinkle {
            from { opacity: 0.5; }
            to { opacity: 1; }
        }

        @keyframes star-drift {
            from { transform: translate3d(0,0,0); }
            to { transform: translate3d(-100px, 50px, 0); }
        }

        /* Panel styles */
        .panel {
            position: relative;
            z-index: 3;
            width: min(92vw, 480px);
            padding: 2.5rem 2.2rem;
            border-radius: 28px;
            background: linear-gradient(160deg, rgba(10, 20, 46, 0.92) 0%, rgba(7, 15, 36, 0.78) 100%);
            border: 1px solid rgba(118, 190, 255, 0.28);
            box-shadow: 0 28px 80px rgba(13, 32, 78, 0.7), inset 0 0 60px rgba(68, 136, 255, 0.12);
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

        /* Theme variations */
        .panel.theme-restored {
            border-color: rgba(40, 167, 69, 0.5);
            box-shadow: 0 28px 80px rgba(40, 167, 69, 0.3), inset 0 0 60px rgba(40, 167, 69, 0.1);
        }

        .panel.theme-error {
            border-color: rgba(220, 53, 69, 0.5);
            box-shadow: 0 28px 80px rgba(220, 53, 69, 0.3), inset 0 0 60px rgba(220, 53, 69, 0.1);
        }

        .panel.theme-scheduled {
            border-color: rgba(255, 193, 7, 0.5);
            box-shadow: 0 28px 80px rgba(255, 193, 7, 0.25), inset 0 0 60px rgba(255, 193, 7, 0.08);
        }

        .emoji {
            font-size: 56px;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 20px rgba(118, 190, 255, 0.3));
        }

        .title {
            font-size: clamp(1.6rem, 4vw, 2rem);
            font-weight: 700;
            color: #f0f6ff;
            margin-bottom: 8px;
        }

        .theme-restored .title { color: #7dffb3; }
        .theme-error .title { color: #ff8a8a; }
        .theme-scheduled .title { color: #ffe066; }

        .lead-text {
            font-size: 1rem;
            color: #b8caf9;
            margin-bottom: 24px;
            line-height: 1.6;
        }

        .info-box {
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
            background: rgba(30, 50, 90, 0.4);
            border: 1px solid rgba(118, 190, 255, 0.2);
            text-align: left;
        }

        .theme-restored .info-box {
            background: rgba(40, 167, 69, 0.15);
            border-color: rgba(40, 167, 69, 0.3);
        }

        .theme-error .info-box {
            background: rgba(220, 53, 69, 0.15);
            border-color: rgba(220, 53, 69, 0.3);
        }

        .theme-scheduled .info-box {
            background: rgba(255, 193, 7, 0.1);
            border-color: rgba(255, 193, 7, 0.25);
        }

        .theme-scheduled .info-box.recovery-box {
            background: rgba(40, 167, 69, 0.15);
            border-color: rgba(40, 167, 69, 0.3);
        }

        .info-box h6 {
            font-weight: 600;
            margin-bottom: 12px;
            color: #a8c8ff;
            font-size: 0.95rem;
        }

        .theme-restored .info-box h6 { color: #7dffb3; }
        .theme-error .info-box h6 { color: #ff8a8a; }
        .theme-scheduled .info-box h6 { color: #ffe066; }
        .theme-scheduled .recovery-box h6 { color: #7dffb3; }

        .info-box ul {
            margin: 0;
            padding-left: 20px;
            color: #95b0f9;
        }

        .info-box li {
            margin-bottom: 6px;
            line-height: 1.5;
        }

        .date-box {
            background: rgba(255, 193, 7, 0.15);
            border-radius: 16px;
            padding: 20px;
            margin: 24px 0;
            border: 2px solid rgba(255, 193, 7, 0.4);
        }

        .date-label {
            font-size: 0.85rem;
            color: #ffe066;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        .date-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
        }

        .note-text {
            font-size: 0.9rem;
            color: #8aaeff;
            margin-bottom: 24px;
            line-height: 1.5;
        }

        .cta-btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            border: none;
            border-radius: 16px;
            padding: 14px 28px;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            background: linear-gradient(135deg, #4a9dff 0%, #2b6cff 100%);
            color: #fff;
            text-decoration: none;
            box-shadow: 0 20px 42px rgba(60, 126, 255, 0.45);
            transition: transform 0.35s ease, box-shadow 0.35s ease;
            cursor: pointer;
        }

        .cta-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 26px 54px rgba(94, 158, 255, 0.55);
        }

        .cta-btn.btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            box-shadow: 0 20px 42px rgba(40, 167, 69, 0.4);
        }

        .cta-btn.btn-success:hover {
            box-shadow: 0 26px 54px rgba(40, 167, 69, 0.55);
        }

        .cta-btn.btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            box-shadow: 0 20px 42px rgba(108, 117, 125, 0.35);
        }

        .footer-text {
            margin-top: 20px;
            font-size: 0.85rem;
            color: #6b7fa8;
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
    <div class="stars stars-layer-3"></div>

<?php if ($isRestored): ?>
<!-- Account Restored Successfully -->
<div class="panel theme-restored">
    <div class="emoji">🎉</div>
    <h1 class="title">Account Restored!</h1>
    <p class="lead-text">Welcome back, <?= $restoredName ?>! Your account has been successfully restored.</p>
    
    <div class="info-box">
        <h6>What this means:</h6>
        <ul>
            <li>Your scheduled deletion has been cancelled</li>
            <li>All your data is intact and accessible</li>
            <li>You can log in and continue using Routina</li>
        </ul>
    </div>
    
    <a href="/login" class="cta-btn btn-success">🔑 Log In Now</a>
</div>

<?php elseif ($errorMsg): ?>
<!-- Error State -->
<div class="panel theme-error">
    <div class="emoji">❌</div>
    <h1 class="title">Unable to Restore Account</h1>
    <p class="lead-text"><?= $errorMsg ?></p>
    
    <div class="info-box">
        <h6>Possible reasons:</h6>
        <ul>
            <li>The cancellation link has expired</li>
            <li>The account has already been permanently deleted</li>
            <li>The link was already used</li>
        </ul>
    </div>
    
    <p class="note-text">If you believe this is an error, please contact support.</p>
    <a href="/" class="cta-btn btn-secondary">Return to Home</a>
</div>

<?php elseif ($isScheduled): ?>
<!-- Account Scheduled for Deletion (Grace Period) -->
<div class="panel theme-scheduled">
    <div class="emoji">⏰</div>
    <h1 class="title">Deletion Scheduled</h1>
    <p class="lead-text">Your account has been scheduled for deletion.</p>
    
    <?php if ($deletionDate): ?>
    <div class="date-box">
        <div class="date-label">Permanent deletion on:</div>
        <div class="date-value"><?= $deletionDate ?></div>
    </div>
    <?php endif; ?>
    
    <div class="info-box recovery-box">
        <h6>✅ You can still recover your account!</h6>
        <ul>
            <li>Check your email for the recovery link</li>
            <li>Click the link to cancel deletion anytime</li>
            <li>All your data will remain intact until the deletion date</li>
        </ul>
    </div>
    
    <p class="note-text">We've sent you an email with instructions to cancel the deletion if you change your mind.</p>
    <a href="/" class="cta-btn">Return to Home</a>
    
    <p class="footer-text">Didn't receive the email? Check your spam folder or contact support.</p>
</div>

<?php else: ?>
<!-- Account Permanently Deleted -->
<div class="panel">
    <div class="emoji">👋</div>
    <h1 class="title">Account Deleted</h1>
    <p class="lead-text">Your account and all associated data have been permanently removed from our servers.</p>
    
    <div class="info-box">
        <h6>What happens now:</h6>
        <ul>
            <li>All your personal data has been erased</li>
            <li>You have been logged out of all sessions</li>
            <li>Your Routina ID is now available for others</li>
        </ul>
    </div>
    
    <p class="note-text">Thank you for using Routina. We're sorry to see you go.</p>
    <a href="/" class="cta-btn">Return to Home</a>
    
    <p class="footer-text">Changed your mind? You can always create a new account.</p>
</div>
<?php endif; ?>

</body>
</html>
