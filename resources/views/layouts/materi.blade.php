<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Materi Siswa')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#0f172a',
                        haze: '#f8fafc',
                        mist: '#eef2ff',
                        tealsoft: '#e6fffb',
                        sunset: '#fff7ed',
                    },
                    boxShadow: {
                        soft: '0 20px 40px rgba(15, 23, 42, 0.08)',
                    },
                },
            },
        }
    </script>
</head>
<body class="min-h-screen bg-gradient-to-br from-haze via-white to-mist text-ink">
    <div class="min-h-screen">
        @yield('content')
    </div>
    @stack('scripts')
</body>
</html>
