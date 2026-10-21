<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>انتهت فترة الاشتراك | النظام متوقف</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Cairo', sans-serif;
            -webkit-tap-highlight-color: transparent;
        }

        html, body {
            width: 100%;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            background-color: #020617;
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px 16px;
            background: 
                radial-gradient(circle at 50% 5%, rgba(239, 68, 68, 0.22) 0%, transparent 60%),
                radial-gradient(circle at 50% 30%, #1e1b4b 0%, #0f172a 55%, #020617 100%);
            background-attachment: fixed;
            color: #f8fafc;
        }

        .container {
            position: relative;
            z-index: 1;
            margin: auto;
            max-width: 520px;
            width: 100%;
            background: rgba(30, 41, 59, 0.75);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-top: 2px solid rgba(239, 68, 68, 0.5);
            border-radius: 24px;
            padding: 40px 28px;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6), 0 0 35px -5px rgba(239, 68, 68, 0.2);
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(15px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .icon-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 88px;
            height: 88px;
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.2) 0%, rgba(220, 38, 38, 0.05) 100%);
            border: 2px solid rgba(239, 68, 68, 0.35);
            border-radius: 50%;
            margin-bottom: 20px;
            box-shadow: 0 0 25px rgba(239, 68, 68, 0.25);
        }

        .icon-wrapper svg {
            width: 44px;
            height: 44px;
            stroke: #ef4444;
            animation: pulse 2.5s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.06);
                opacity: 0.85;
            }
        }

        .status-badge {
            display: inline-block;
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.35);
            padding: 6px 18px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 14px;
            letter-spacing: 0.3px;
        }

        h1 {
            font-size: 26px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 12px;
            line-height: 1.35;
            word-break: break-word;
        }

        p.desc {
            font-size: 15px;
            color: #94a3b8;
            line-height: 1.65;
            margin-bottom: 24px;
            word-break: break-word;
        }

        .highlight-box {
            background: rgba(15, 23, 42, 0.65);
            border: 1px dashed rgba(239, 68, 68, 0.35);
            border-radius: 14px;
            padding: 16px 18px;
            margin-bottom: 24px;
            text-align: right;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .highlight-box svg {
            flex-shrink: 0;
            width: 22px;
            height: 22px;
            stroke: #f87171;
            margin-top: 2px;
        }

        .highlight-box p {
            font-size: 13.5px;
            color: #cbd5e1;
            line-height: 1.6;
            margin: 0;
        }

        .actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
            width: 100%;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 13px 20px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.25s ease;
            cursor: pointer;
            border: none;
            width: 100%;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #ffffff;
            box-shadow: 0 8px 20px -4px rgba(239, 68, 68, 0.4);
        }

        .btn-primary:active {
            transform: scale(0.98);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.06);
            color: #cbd5e1;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .btn-secondary:active {
            transform: scale(0.98);
        }

        .footer-note {
            margin-top: 20px;
            font-size: 12.5px;
            color: #64748b;
        }

        /* تحسين التجاوب للهواتف والشاشات الصغيرة */
        @media (max-width: 480px) {
            body {
                padding: 16px 12px;
            }

            .container {
                padding: 28px 18px;
                border-radius: 20px;
                max-width: 100%;
            }

            .icon-wrapper {
                width: 74px;
                height: 74px;
                margin-bottom: 16px;
            }

            .icon-wrapper svg {
                width: 38px;
                height: 38px;
            }

            .status-badge {
                font-size: 12px;
                padding: 5px 14px;
                margin-bottom: 12px;
            }

            h1 {
                font-size: 21px;
                margin-bottom: 10px;
            }

            p.desc {
                font-size: 13.5px;
                line-height: 1.6;
                margin-bottom: 20px;
            }

            .highlight-box {
                padding: 13px 14px;
                margin-bottom: 20px;
                gap: 10px;
                border-radius: 12px;
            }

            .highlight-box svg {
                width: 20px;
                height: 20px;
            }

            .highlight-box p {
                font-size: 12.5px;
                line-height: 1.55;
            }

            .btn {
                padding: 12px 16px;
                font-size: 14px;
                border-radius: 10px;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="icon-wrapper">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.5a9 9 0 110 18 9 9 0 010-18zm.008 14.25h.005v.008H12.008v-.008z" />
            </svg>
        </div>

        <div>
            <span class="status-badge">انتهت فترة الاشتراك</span>
        </div>

        <h1>تم إيقاف النظام مؤقتاً</h1>

        <p class="desc">
            لقد انتهت فترة الاشتراك الخاصة بالنظام. لاستئناف تشغيل البرنامج والوصول إلى كافة البيانات والفواتير، يرجى سداد رسوم التجديد.
        </p>

        <div class="highlight-box">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <p>
                <strong>تنبيه هام:</strong> جميع بياناتك ومعاملاتك محفوظة بأمان تام في قاعدة البيانات، وسيتم تفعيل النظام فوراً وتلقائياً بمجرد تأكيد عملية السداد.
            </p>
        </div>

        <div class="actions">
            <a href="https://wa.me/?text={{ urlencode('مرحباً، أود تجديد اشتراك نظام الورشة وسداد الرسوم.') }}" target="_blank" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
                تواصل مع الإدارة / تجديد الاشتراك
            </a>

            <button onclick="window.location.reload();" class="btn btn-secondary">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
                </svg>
                تحديث الصفحة (بعد السداد)
            </button>
        </div>

        <div class="footer-note">
            نظام إدارة الورش والمعارض &copy; {{ date('Y') }}
        </div>
    </div>

</body>
</html>
