<!DOCTYPE html>
<html>

<head>
    <title>@yield('title', 'Bulk Import Users')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @yield('head')
</head>

<body>
    @yield('content')
</body>

</html>
