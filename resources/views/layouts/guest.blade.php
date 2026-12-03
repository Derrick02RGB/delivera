<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Masuk') — DELIVERA</title>
    <link rel="stylesheet" href="{{ asset('css/delivera.css') }}">
</head>
<body>
    <div class="auth-wrapper">
        @yield('content')
    </div>
    <script src="{{ asset('js/delivera.js') }}"></script>
</body>
</html>
