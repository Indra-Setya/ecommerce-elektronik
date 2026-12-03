<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <script>
            try {
                const savedScheme = localStorage.getItem('color-scheme');
                const meta = document.querySelector('meta[name="color-scheme"]');
                if (meta) {
                    meta.setAttribute('content', savedScheme === 'light' || savedScheme === 'dark' ? savedScheme : 'light dark');
                }
            } catch (e) {}
        </script>

        <title inertia>{{ config('app.name', 'Voltara Electronics') }}</title>
        <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=voltara2">
        <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png?v=voltara2">
        <link rel="shortcut icon" href="/favicon.ico?v=voltara2">

        @routes
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased selection:bg-indigo-500/20 selection:text-indigo-700 dark:selection:text-indigo-300">
        @inertia
    </body>
</html>
