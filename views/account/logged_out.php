<?php
// views/account/logged_out.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Logged out - Routina</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="/css/login-matrix.css" />
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;600;700&family=Space+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body class="hud-login">

    <div id="stars"></div>
    <div id="stars2"></div>

    <div class="login-stage">
        <div class="float-wrap">
            <div class="hud-orbit" aria-hidden="true">
                <div class="hud-ring ring-1"></div>
                <div class="hud-ring ring-2"></div>
                <div class="hud-ring ring-3"></div>
                <div class="hud-ticks"></div>
                <div class="hud-scan"></div>
            </div>

            <div class="login-box hud-panel" tabindex="0">
                <div class="hud-header">
                    <div class="hud-title">LOGOUT</div>
                </div>

                <div class="logout-body">
                    <p>See you soon.</p>
                    <p>Roam the cosmos until you return.</p>
                </div>

                <div class="hud-actions logout-actions">
                    <a href="/login" class="hud-btn">Establish Link</a>
                </div>
            </div>
        </div>
    </div>

    <div class="logout-lines">
        <p>SESSION TERMINATED</p>
        <p>UPLINK_OFFLINE</p>
        <p>DRIFT_MODE_ACTIVE</p>
    </div>

    <script src="/js/login-parallax.js" defer></script>
    <style>
        .logout-lines {
            position: fixed;
            left: 28px;
            bottom: 24px;
            text-align: left;
            margin: 0;
            font-family: 'Orbitron', sans-serif;
            letter-spacing: 0.2em;
            font-size: 0.85rem;
            color: #ff6b6b;
            animation: pulse-warning 1.6s ease-in-out infinite;
            z-index: 4;
        }
        .logout-lines p { margin: 6px 0; }
        @keyframes pulse-warning {
            0%, 100% { opacity: 0.35; text-shadow: 0 0 0 rgba(255, 107, 107, 0.0); }
            50% { opacity: 1; text-shadow: 0 0 12px rgba(255, 107, 107, 0.55); }
        }
        .logout-body {
            text-align: center;
            margin-bottom: 18px;
            color: rgba(223,247,255,0.75);
            font-size: 0.95rem;
        }
        .logout-body p { margin: 6px 0; }
        .logout-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
        }
    </style>
</body>
</html>
