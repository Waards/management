<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - CIANAN Portal</title>
    <link rel="icon" type="image/x-icon" href="favicon.png">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #1a2a4a;
            font-family: 'Barlow', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            padding: 20px;
        }

        .card {
            background: #ffffff;
            border-radius: 16px;
            width: 100%;
            max-width: 420px;
            padding: 44px 40px 36px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
        }

        /* Logo */
        .logo-wrap {
            text-align: center;
            margin-bottom: 6px;
        }

        .logo-wrap img {
            height: 52px;
            width: auto;
        }

        /* Title */
        .portal-title {
            text-align: center;
            font-size: 20px;
            font-weight: 700;
            color: #1a2a4a;
            margin-bottom: 28px;
            letter-spacing: 0.3px;
        }

        /* Divider line under title */
        .divider {
            width: 48px;
            height: 3px;
            background: #f0b429;
            border-radius: 2px;
            margin: 0 auto 28px;
        }

        /* Info box */
        .info-box {
            background: #f4f7ff;
            border-left: 4px solid #1a2a4a;
            border-radius: 0 10px 10px 0;
            padding: 18px 20px;
            margin-bottom: 28px;
        }

        .info-box .icon-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .info-box .lock-icon {
            width: 36px;
            height: 36px;
            background: #1a2a4a;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .info-box .lock-icon svg {
            width: 18px;
            height: 18px;
            fill: #f0b429;
        }

        .info-box .heading {
            font-size: 15px;
            font-weight: 700;
            color: #1a2a4a;
        }

        .info-box p {
            font-size: 14px;
            color: #444;
            line-height: 1.6;
        }

        /* Contact highlight */
        .contact-highlight {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #1a2a4a;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 10px;
            width: 100%;
            justify-content: center;
            margin-bottom: 10px;
            letter-spacing: 0.3px;
        }

        .contact-highlight svg {
            width: 18px;
            height: 18px;
            fill: #f0b429;
            flex-shrink: 0;
        }

        .contact-name {
            color: #f0b429;
        }

        /* Sub note */
        .sub-note {
            text-align: center;
            font-size: 12px;
            color: #888;
            margin-bottom: 24px;
        }

        /* Back link */
        .back-link {
            text-align: center;
        }

        .back-link a {
            color: #1a2a4a;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s;
        }

        .back-link a:hover {
            color: #f0b429;
        }

        .back-link a svg {
            width: 14px;
            height: 14px;
            fill: currentColor;
        }

        /* Footer */
        .footer {
            text-align: center;
            margin-top: 28px;
            font-size: 11px;
            color: #aaa;
            letter-spacing: 0.2px;
        }
    </style>
</head>
<body>
    <div class="card">

        <div class="logo-wrap">
            <img src="image.png" alt="CIANAN Corp Logo">
        </div>

        <p class="portal-title">CIANAN Portal</p>
        <div class="divider"></div>

        <div class="info-box">
            <div class="icon-row">
                <div class="lock-icon">
                    <!-- Lock icon -->
                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M18 8h-1V6A5 5 0 0 0 7 6v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zm-6 9a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm3.1-9H8.9V6a3.1 3.1 0 1 1 6.2 0v2z"/>
                    </svg>
                </div>
                <span class="heading">Password Reset</span>
            </div>
            <p>Forgot your password? No worries. Please reach out to your I.T. support to have your password reset.</p>
        </div>

        <div class="contact-highlight">
            <!-- Person icon -->
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
            </svg>
            Contact &nbsp;<span class="contact-name">I.T. Jay</span>&nbsp; for a new password
        </div>

        <p class="sub-note">Your I.T. support will verify your identity and assist you.</p>

        <div class="back-link">
            <a href="login.php">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/>
                </svg>
                Back to Login
            </a>
        </div>

        <p class="footer">© 2026 CIANAN CORPORATION. All rights reserved.</p>
    </div>
</body>
</html>