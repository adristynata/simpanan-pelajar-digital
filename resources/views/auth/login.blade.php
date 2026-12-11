<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login Admin - {{ config('app.name', 'SimPel') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-gray-900 antialiased">
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
        <div class="text-center mb-8">
            <div class="inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-600 text-white text-2xl font-bold mb-3">
                SS
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Login Admin SimPel</h1>
            <p class="text-sm text-gray-500 mt-1">Pilih role untuk masuk</p>
        </div>

        <div class="w-full sm:max-w-lg px-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <a href="{{ route('login.admin-bank') }}"
               class="group flex flex-col items-center p-6 bg-white rounded-2xl shadow-sm border-2 border-emerald-100 hover:border-emerald-400 hover:shadow-md transition">
                <div class="h-14 w-14 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-xl font-bold mb-3 group-hover:scale-105 transition">
                    AB
                </div>
                <div class="text-base font-bold text-emerald-900">Admin Bank</div>
                <div class="text-xs text-gray-500 mt-1 text-center">Kelola tabungan siswa di bank Anda</div>
            </a>

            <a href="{{ route('login.super-admin') }}"
               class="group flex flex-col items-center p-6 bg-white rounded-2xl shadow-sm border-2 border-blue-100 hover:border-blue-400 hover:shadow-md transition">
                <div class="h-14 w-14 rounded-xl bg-blue-700 text-white flex items-center justify-center text-xl font-bold mb-3 group-hover:scale-105 transition">
                    SA
                </div>
                <div class="text-base font-bold text-blue-900">Super Admin</div>
                <div class="text-xs text-gray-500 mt-1 text-center">Monitoring & manajemen platform</div>
            </a>
        </div>

        <p class="text-xs text-gray-400 mt-8">Siswa? Login melalui aplikasi mobile SimPel.</p>
    </div>
</body>
</html>
