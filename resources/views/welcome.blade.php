@extends('layouts.app')

@section('title', 'SiMeter Air - Sistem Pencatatan Meteran Air Harian')

@section('content')
<div class="space-y-10 py-4">
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-sky-950 to-cyan-900 p-8 text-white shadow-xl sm:p-12">
        <div class="relative z-10 grid gap-10 lg:grid-cols-12 lg:items-center">
            <div class="space-y-6 lg:col-span-7">
                <span class="inline-flex items-center gap-2 rounded-full border border-sky-400/30 bg-sky-500/20 px-3.5 py-1 text-xs font-semibold tracking-wide text-sky-200 uppercase">
                    Sistem Monitoring &amp; Pencatatan Air
                </span>
                <h1 class="text-3xl leading-tight font-bold tracking-tight sm:text-4xl lg:text-5xl">
                    Pencatatan Meteran Air Harian Terintegrasi
                </h1>
                <p class="max-w-2xl text-base leading-relaxed text-slate-200 sm:text-lg">
                    Catat angka meteran air harian oleh petugas di lapangan dan pantau otomatis
                    <strong class="font-semibold text-white">hasil akhir akumulasi meteran hari kemarin dan hari ini</strong>
                    lengkap dengan grafik tren interaktif di halaman admin.
                </p>

                <div class="flex flex-wrap gap-3 pt-2">
                    @auth
                        <a
                            href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-400"
                        >
                            Buka {{ auth()->user()->isAdmin() ? 'Dashboard Admin' : 'Dashboard User' }}
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-400"
                        >
                            Masuk ke Sistem
                        </a>
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20"
                        >
                            Daftar Akun User
                        </a>
                    @endauth
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-5">
                <div class="rounded-2xl border border-white/10 bg-white/10 p-5 backdrop-blur-sm">
                    <p class="text-xs font-medium text-sky-200 uppercase">Meteran Hari Kemarin</p>
                    <p class="mt-2 text-2xl font-bold">{{ number_format($summary['yesterday_total'], 2, ',', '.') }} <span class="text-sm font-normal text-sky-200">m³</span></p>
                    <p class="mt-1 text-xs text-slate-300">{{ $summary['yesterday_date']->format('d M Y') }}</p>
                </div>

                <div class="rounded-2xl border border-white/10 bg-white/10 p-5 backdrop-blur-sm">
                    <p class="text-xs font-medium text-sky-200 uppercase">Meteran Hari Ini</p>
                    <p class="mt-2 text-2xl font-bold">{{ number_format($summary['today_total'], 2, ',', '.') }} <span class="text-sm font-normal text-sky-200">m³</span></p>
                    <p class="mt-1 text-xs text-slate-300">{{ $summary['reference_date']->format('d M Y') }}</p>
                </div>

                <div class="rounded-2xl border border-emerald-300/30 bg-emerald-500/20 p-5 backdrop-blur-sm sm:col-span-2">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-emerald-200 uppercase">Hasil Akhir Akumulasi (Kemarin + Hari Ini)</p>
                        <span class="rounded-full bg-emerald-400/20 px-2.5 py-0.5 text-xs font-medium text-emerald-100">{{ $activeMetersCount }} Titik Aktif</span>
                    </div>
                    <p class="mt-2 text-3xl font-bold text-white">{{ number_format($summary['accumulated_yesterday_today'], 2, ',', '.') }} <span class="text-base font-normal text-emerald-100">m³</span></p>
                    <p class="mt-1 text-xs text-emerald-100/90">
                        Akumulasi otomatis: {{ number_format($summary['yesterday_total'], 2, ',', '.') }} m³ + {{ number_format($summary['today_total'], 2, ',', '.') }} m³
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="grid gap-6 md:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-100 text-sky-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Tampilan User / Petugas</h2>
                    <p class="text-xs text-slate-500">Input harian &amp; pemantauan riwayat</p>
                </div>
            </div>
            <ul class="mt-4 space-y-2.5 text-sm text-slate-600">
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-500"></span>
                    <span>Form pencatatan meteran air harian per titik meteran dengan kalkulasi pratinjau akumulasi kemarin + hari ini.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-500"></span>
                    <span>Checklist meteran yang sudah dicatat hari ini dan yang masih menunggu pencatatan.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-500"></span>
                    <span>Grafik tren pencatatan pribadi 14 hari terakhir dan riwayat catatan yang dapat diperbarui sebelum diverifikasi admin.</span>
                </li>
            </ul>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Tampilan Admin</h2>
                    <p class="text-xs text-slate-500">Rekap harian, akumulasi &amp; chart interaktif</p>
                </div>
            </div>
            <ul class="mt-4 space-y-2.5 text-sm text-slate-600">
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
                    <span>Data meter harian lengkap seluruh titik meteran dengan kolom <strong>Meter Kemarin</strong>, <strong>Meter Hari Ini</strong>, dan <strong>Hasil Akhir Akumulasi</strong>.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
                    <span>Chart tren harian (7/14/30 hari) &amp; chart perbandingan akumulasi per titik meteran.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
                    <span>Verifikasi catatan petugas, kelola titik meteran baru, edit/hapus data, serta export laporan CSV.</span>
                </li>
            </ul>
        </div>
    </section>
</div>
@endsection
