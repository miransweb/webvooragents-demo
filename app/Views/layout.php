<!doctype html>
<html lang="nl" class="h-full bg-stone-50 text-stone-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= \App\Core\View::e($title ?? 'WebVoorAgents') ?></title>
    <link rel="stylesheet" href="/css/app.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400&family=Inter:wght@400;500;600;700&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
    <!-- app.js MOET vóór Alpine laden — registreert Alpine.data via 'alpine:init' event -->
    <script defer src="/js/app.js"></script>
    <!-- @alpinejs/csp: CSP-veilige build, draait zonder 'unsafe-eval'. Vereist dat
         alle directives property/method-references zijn (geen inline expressies). -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        serif: ['Fraunces', 'serif'],
                        editorial: ['Instrument Serif', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        wood: {
                            50:  '#faf7f2',
                            100: '#f3ece1',
                            200: '#e4d4b8',
                            300: '#cdb284',
                            400: '#b08c58',
                            500: '#936e3d',
                            600: '#79572f',
                            700: '#5e4425',
                            800: '#43311b',
                            900: '#2e2213',
                        },
                        amber: {
                            700: '#b45309',
                        },
                    },
                }
            }
        }
    </script>
</head>
<body class="min-h-full flex flex-col font-sans antialiased">
    <header class="border-b border-stone-200/80 bg-white/60 backdrop-blur">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="/" class="font-serif text-xl text-wood-800 tracking-tight">WebVoorAgents</a>
            <nav class="flex items-center gap-6 text-sm text-stone-600">
                <a href="/demo/upload" class="hover:text-wood-700">Upload-flow</a>
                <a href="/demo/search" class="hover:text-wood-700">Zoek live</a>
                <a href="/preview" class="hover:text-wood-700">Bekijk container</a>
                <span class="text-xs uppercase tracking-wider text-stone-400 border border-stone-200 rounded-full px-2 py-1">demo</span>
            </nav>
        </div>
    </header>
    <main class="flex-1">
        <?= $content ?? '' ?>
    </main>
    <footer class="border-t border-stone-200/80 text-xs text-stone-500">
        <div class="max-w-6xl mx-auto px-6 py-6 flex flex-wrap items-center justify-between gap-4">
            <span>WebVoorAgents — hypothese-demo. Niet voor productie.</span>
            <span>MiransWeb (KvK 83434194)</span>
        </div>
    </footer>
</body>
</html>
