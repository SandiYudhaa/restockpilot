<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RestockPilot') — RestockPilot</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                },
            },
        };
        if (localStorage.getItem('rp-theme') === 'dark' ||
            (!localStorage.getItem('rp-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen antialiased transition-colors duration-200">

    @auth
    <header class="sticky top-0 z-30 border-b border-slate-200 dark:border-slate-800 bg-white/90 dark:bg-slate-900/90 backdrop-blur">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4 py-3.5">
                <div class="flex items-center gap-6">
                    <a href="{{ route('dashboard') }}" class="text-base font-semibold tracking-tight text-slate-900 dark:text-white">
                        RestockPilot
                    </a>
                    <nav class="hidden md:flex items-center gap-1 text-sm">
                        @php
                            $navItems = [
                                ['route' => 'dashboard', 'label' => 'Dashboard'],
                                ['route' => 'ingredients.index', 'label' => 'Bahan Baku'],
                                ['route' => 'suppliers.index', 'label' => 'Supplier'],
                                ['route' => 'menus.index', 'label' => 'Menu & Resep'],
                                ['route' => 'sales.index', 'label' => 'Penjualan'],
                                ['route' => 'purchase-orders.index', 'label' => 'Purchase Order'],
                                ['route' => 'agent.logs', 'label' => 'Audit Trail AI'],
                            ];
                        @endphp
                        @foreach ($navItems as $item)
                            <a href="{{ route($item['route']) }}"
                               class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs($item['route']) ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 font-medium' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <span class="hidden sm:inline text-slate-500 dark:text-slate-400">
                        {{ auth()->user()->business_name }}
                    </span>
                    <button type="button" onclick="toggleTheme()"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium hover:bg-slate-100 dark:hover:bg-slate-800">
                        <span id="theme-label">Mode Gelap</span>
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>

            {{-- Navigasi responsif untuk layar kecil --}}
            <nav class="flex md:hidden items-center gap-1 overflow-x-auto pb-2.5 text-xs">
                @foreach ($navItems as $item)
                    <a href="{{ route($item['route']) }}"
                       class="whitespace-nowrap px-2.5 py-1.5 rounded-md {{ request()->routeIs($item['route']) ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900 font-medium' : 'text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>
    @endauth

    <main class="@auth max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 @else min-h-screen flex items-center justify-center px-4 py-12 @endauth">
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-rose-200 dark:border-rose-900 bg-rose-50 dark:bg-rose-950/50 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 dark:border-rose-900 bg-rose-50 dark:bg-rose-950/50 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script>
        function syncThemeLabel() {
            const label = document.getElementById('theme-label');
            if (!label) return;
            label.textContent = document.documentElement.classList.contains('dark') ? 'Mode Terang' : 'Mode Gelap';
        }
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('rp-theme', isDark ? 'dark' : 'light');
            syncThemeLabel();
        }
        syncThemeLabel();
    </script>
</body>
</html>