<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $statusCode ?? 500 }} | {{ $title ?? 'Session / Login Error' }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7fb 0%, #e9eef8 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #1f2937;
        }
        .error-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 12px 35px rgba(15, 23, 42, 0.08);
            max-width: 440px;
            width: 100%;
            padding: 36px 28px;
            text-align: center;
        }
        .error-badge {
            display: inline-block;
            background: #fee2e2;
            color: #dc2626;
            font-weight: 700;
            font-size: 14px;
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 16px;
            letter-spacing: 0.5px;
        }
        .error-title {
            font-size: 22px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 10px;
        }
        .error-desc {
            font-size: 15px;
            line-height: 1.6;
            color: #6b7280;
            margin-bottom: 26px;
        }
        .login-btn {
            display: inline-block;
            width: 100%;
            background: #4634ff;
            color: #ffffff;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            padding: 13px 20px;
            border-radius: 10px;
            transition: background 0.2s ease, transform 0.1s ease;
        }
        .login-btn:hover {
            background: #3725e0;
        }
        .login-btn:active {
            transform: scale(0.99);
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-badge">Error {{ $statusCode ?? 500 }}</div>
        <h1 class="error-title">{{ $title ?? 'Session Expired or Server Error' }}</h1>
        <p class="error-desc">
            {{ $message ?? 'Something went wrong or your session timed out. Please click below to go back to the login page.' }}
        </p>
        <a href="{{ url('/admin') }}" class="login-btn">Go to Login</a>
    </div>
</body>
</html>
