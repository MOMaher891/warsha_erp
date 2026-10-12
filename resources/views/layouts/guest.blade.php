<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ setting('business_name', 'ورشة - إدارة المعرض والورشة') }}</title>

    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme_mode');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <style>
        :root {
            --color-primary: {{ setting('color_primary', '#d97706') }};
            --color-primary-hover: {{ setting('color_primary_hover', '#b45309') }};
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="theme-bg-page theme-text-main antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        @yield('content')
    </div>
</body>
</html>
