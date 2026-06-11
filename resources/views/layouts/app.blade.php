<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Lab Partner') — mediyara</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100/80">
    <div class="flex min-h-screen">
        @include('layouts.partials.sidebar')
        <main class="flex min-w-0 flex-1 flex-col">
            @include('layouts.partials.navbar')
            <div class="flex-1 p-4 sm:p-6 lg:p-8">
                @include('layouts.partials.flash')
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
