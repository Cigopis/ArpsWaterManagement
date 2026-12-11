<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SiMeter Air - Pencatatan Meteran Air Harian')</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%230ea5e9'/%3E%3Cstop offset='100%25' stop-color='%2306b6d4'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Cpath d='M32 14l12.5 12.5a17.7 17.7 0 1 1-25 0z' fill='none' stroke='%23ffffff' stroke-width='4.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <nav class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z" />
                        </svg>
                    </span>
                    <div>
                        <span class="block text-sm font-bold tracking-tight text-slate-900">SiMeter Air</span>
                        <span class="block text-[11px] text-slate-500">Pencatatan Meteran Harian</span>
                    </div>
                </a>

                @auth
                    <div class="hidden items-center gap-1.5 sm:flex">
                        @if (auth()->user()->isAdmin())
                            <a
                                href="{{ route('admin.dashboard') }}"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-sky-50 text-sky-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <x-icon name="chart-bar" class="h-3 w-3" />
                                <span>Dashboard Admin</span>
                            </a>
                            <a
                                href="{{ route('admin.realtime') }}"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('admin.realtime*') ? 'bg-sky-50 text-sky-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <x-icon name="gauge" class="h-3 w-3" />
                                <span>Monitoring Realtime</span>
                            </a>
                        @endif
                        <a
                            href="{{ route('user.dashboard') }}"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('user.*') ? 'bg-sky-50 text-sky-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <x-icon name="clipboard" class="h-3 w-3" />
                            <span>{{ auth()->user()->isAdmin() ? 'Tampilan Input User' : 'Dashboard User' }}</span>
                        </a>
                    </div>
                @endauth
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                @auth
                    <div class="hidden items-center gap-2.5 md:flex">
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ auth()->user()->isAdmin() ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700' }}">
                            <x-icon :name="auth()->user()->isAdmin() ? 'shield' : 'user'" class="h-3.5 w-3.5" />
                            <span>{{ auth()->user()->isAdmin() ? 'Administrator' : 'User / Petugas' }}</span>
                        </span>
                        <span class="text-sm font-medium text-slate-700">{{ auth()->user()->name }}</span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900"
                        >
                            <x-icon name="logout" class="h-4 w-4 text-slate-500" />
                            <span>Keluar</span>
                        </button>
                    </form>

                    <button
                        type="button"
                        id="mobileNavButton"
                        onclick="toggleMobileNav()"
                        aria-expanded="false"
                        aria-controls="mobileNavMenu"
                        aria-label="Buka menu navigasi"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white p-2 text-slate-700 transition hover:bg-slate-100 sm:hidden"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                    >
                        <x-icon name="login" class="h-4 w-4 text-slate-500" />
                        <span>Masuk</span>
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-sky-600 px-3 py-1.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700"
                    >
                        <x-icon name="user" class="h-4 w-4" />
                        <span>Daftar</span>
                    </a>
                @endauth
            </div>
        </div>

        @auth
            <div id="mobileNavMenu" class="hidden border-t border-slate-200 bg-white px-4 py-3 sm:hidden">
                <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-3">
                    <span class="text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ auth()->user()->isAdmin() ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700' }}">
                        <x-icon :name="auth()->user()->isAdmin() ? 'shield' : 'user'" class="h-3 w-3" />
                        <span>{{ auth()->user()->isAdmin() ? 'Administrator' : 'User / Petugas' }}</span>
                    </span>
                </div>

                <div class="space-y-1">
                    @if (auth()->user()->isAdmin())
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-sky-50 text-sky-700' : 'text-slate-700 hover:bg-slate-100' }}"
                        >
                            <x-icon name="chart-bar" class="h-4 w-4" />
                            <span>Dashboard Admin</span>
                        </a>
                        <a
                            href="{{ route('admin.realtime') }}"
                            class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.realtime*') ? 'bg-sky-50 text-sky-700' : 'text-slate-700 hover:bg-slate-100' }}"
                        >
                            <x-icon name="gauge" class="h-4 w-4" />
                            <span>Monitoring Realtime</span>
                        </a>
                    @endif
                    <a
                        href="{{ route('user.dashboard') }}"
                        class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition {{ request()->routeIs('user.*') ? 'bg-sky-50 text-sky-700' : 'text-slate-700 hover:bg-slate-100' }}"
                    >
                        <x-icon name="clipboard" class="h-4 w-4" />
                        <span>{{ auth()->user()->isAdmin() ? 'Tampilan Input User' : 'Dashboard User' }}</span>
                    </a>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="mt-3 border-t border-slate-100 pt-3">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                    >
                        <x-icon name="logout" class="h-4 w-4 text-slate-500" />
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        @endauth
    </nav>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="mb-6 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                    </svg>
                    <span class="font-medium">{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Terdapat kesalahan pada input:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script>
        function toggleMobileNav() {
            const menu = document.getElementById('mobileNavMenu');
            const btn = document.getElementById('mobileNavButton');
            if (!menu || !btn) return;
            const isHidden = menu.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        }
    </script>
    @stack('scripts')
</body>
</html>
