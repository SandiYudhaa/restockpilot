@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 shadow-sm">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold">RestockPilot</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Agen Pengadaan Bahan Baku UMKM F&amp;B</p>
        </div>
        <button type="button" onclick="toggleTheme()"
                class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs">
            <span id="theme-label">Mode Gelap</span>
        </button>
    </div>

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium mb-1">Email Usaha</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 dark:focus:ring-slate-300">
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Kata Sandi</label>
            <input type="password" name="password" required
                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 dark:focus:ring-slate-300">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input type="checkbox" name="remember" class="rounded border-slate-300">
            Ingat sesi saya
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 py-2.5 text-sm font-medium hover:opacity-90 transition">
            Masuk ke Dashboard
        </button>
    </form>

    <p class="text-sm text-center text-slate-500 dark:text-slate-400 mt-6">
        Belum mendaftarkan usaha?
        <a href="{{ route('register') }}" class="font-medium text-slate-900 dark:text-white underline">Daftar Akun UMKM</a>
    </p>
</div>
@endsection