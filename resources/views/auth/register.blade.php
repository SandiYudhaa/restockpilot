@extends('layouts.app')

@section('title', 'Daftar Akun UMKM')

@section('content')
<div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 shadow-sm">
    <div class="mb-6">
        <h1 class="text-xl font-semibold">Daftarkan Usaha UMKM</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Atur profil usaha dan batas anggaran kas awal untuk Agen AI.</p>
    </div>

    <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Nama Pemilik</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Nama Usaha / Kedai</label>
                <input type="text" name="business_name" value="{{ old('business_name') }}" required placeholder="Contoh: Kedai Kopi Senja"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Batas Kas Belanja (Rp)</label>
                <input type="number" name="available_cash_budget" value="{{ old('available_cash_budget', 2500000) }}" min="0" required
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Nomor WhatsApp Usaha</label>
                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}" placeholder="62812xxxx"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required
                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Kata Sandi</label>
                <input type="password" name="password" required
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" required
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3.5 py-2 text-sm">
            </div>
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 py-2.5 text-sm font-medium hover:opacity-90 transition">
            Buat Akun &amp; Mulai
        </button>
    </form>

    <p class="text-sm text-center text-slate-500 dark:text-slate-400 mt-6">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" class="font-medium text-slate-900 dark:text-white underline">Masuk di sini</a>
    </p>
</div>
@endsection