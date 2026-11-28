@extends('layouts.app')

@section('title', 'Dashboard Admin - Data Meter Harian & Akumulasi')

@section('content')
<div class="space-y-6">
    <!-- Admin Header & Filter Controls -->
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:flex-row lg:items-center lg:justify-between">
        <div>
            <span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                Panel Administrator
            </span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">
                Monitoring Data Meter Air Harian &amp; Akumulasi
            </h1>
            <p class="text-sm text-slate-500">
                Data meter harian, hasil akhir akumulasi dari meteran hari kemarin ({{ $summary['yesterday_date']->format('d M Y') }}) &amp; hari ini ({{ $summary['reference_date']->format('d M Y') }}), serta grafik tren.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                onclick="openAdminModal('adminCreateReadingModal')"
                class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-sky-700"
            >
                + Tambah Data Meter
            </button>
            <button
                type="button"
                onclick="openAdminModal('adminCreateMeterModal')"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
            >
                + Titik Meteran
            </button>
            <a
                href="{{ route('admin.readings.export', ['date' => $referenceDate->toDateString(), 'water_meter_id' => $selectedMeterId]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100"
            >
                Export CSV
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('admin.dashboard') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-4">
        <div>
            <label for="filter_date" class="block text-xs font-semibold text-slate-600 uppercase">Tanggal Acuan (Hari Ini)</label>
            <input
                id="filter_date"
                name="date"
                type="date"
                value="{{ $referenceDate->toDateString() }}"
                class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none"
            >
        </div>

        <div>
            <label for="filter_meter" class="block text-xs font-semibold text-slate-600 uppercase">Titik Meteran</label>
            <select
                id="filter_meter"1
                name="water_meter_id"
                class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none"
            >
                <option value="">Semua Titik Meteran</option>
                @foreach ($meters as $meter)
                    <option value="{{ $meter->id }}" @selected((string) $selectedMeterId === (string) $meter->id)>
                        {{ $meter->code }} - {{ $meter->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter_range" class="block text-xs font-semibold text-slate-600 uppercase">Rentang Chart</label>
            <select
                id="filter_range"
                name="range"
                class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none"
            >
                <option value="7" @selected($rangeDays === 7)>7 Hari Terakhir</option>
                <option value="14" @selected($rangeDays === 14)>14 Hari Terakhir</option>
                <option value="30" @selected($rangeDays === 30)>30 Hari Terakhir</option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button
                type="submit"
                class="flex-1 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800"
            >
                Terapkan Filter
            </button>
            <a
                href="{{ route('admin.dashboard') }}"
                class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100"
            >
                Reset
            </a>
        </div>
    </form>

    <!-- 4 Highlighted KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Meteran Hari Kemarin</p>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                    {{ $summary['yesterday_date']->format('d M') }}
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-bold text-slate-900">
                {{ number_format($summary['yesterday_total'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Total angka meter hari sebelumnya</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Meteran Hari Ini</p>
                <span class="rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-medium text-sky-700">
                    {{ $summary['reference_date']->format('d M') }}
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-bold text-sky-600">
                {{ number_format($summary['today_total'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs {{ $summary['difference'] >= 0 ? 'text-emerald-600' : 'text-amber-600' }}">
                {{ $summary['difference'] >= 0 ? '+' : '' }}{{ number_format($summary['difference'], 2, ',', '.') }} m³ dibanding kemarin
            </p>
        </div>

        <div class="rounded-2xl bg-gradient-to-br from-sky-600 via-cyan-600 to-emerald-600 p-5 text-white shadow-md">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-sky-100 uppercase">Pemakaian Hari ini</p>
                <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px] font-semibold text-white">
                    Akumulasi
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-bold">
                {{ number_format($summary['accumulated_yesterday_today'], 2, ',', '.') }}
                <span class="text-sm font-normal text-sky-100">m³</span>
            </p>
            <p class="mt-1 text-xs text-sky-50">
                Kemarin ({{ number_format($summary['yesterday_total'], 2, ',', '.') }}) - Hari Ini ({{ number_format($summary['today_total'], 2, ',', '.') }})
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Total Kumulatif s/d Hari Ini</p>
                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                    {{ $summary['recorded_meters_today'] }}/{{ $summary['total_active_meters'] }} Meter
                </span>
            </div>
            <p class="mt-2.5 text-3xl font-bold text-slate-900">
                {{ number_format($summary['overall_cumulative'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Seluruh pencatatan s/d {{ $summary['reference_date']->format('d M Y') }}</p>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-8">
            <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Grafik Meter Harian &amp; Hasil Akhir Akumulasi</h2>
                    <p class="text-xs text-slate-500">
                        Perbandingan Meter Kemarin, Meter Hari Ini, dan Hasil Akhir Akumulasi (Kemarin + Hari Ini) selama {{ $rangeDays }} hari terakhir
                    </p>
                </div>
            </div>
            <div class="h-80">
                <canvas id="adminAccumulationChart" data-chart='@json($chartData)'></canvas>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-4">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-slate-900">Akumulasi per Titik Meteran</h2>
                <p class="text-xs text-slate-500">
                    Kemarin ({{ $summary['yesterday_date']->format('d M') }}) vs Hari Ini ({{ $summary['reference_date']->format('d M') }})
                </p>
            </div>
            <div class="h-80">
                <canvas id="adminPerMeterChart" data-chart='@json($chartData['per_meter'])'></canvas>
            </div>
        </div>
    </div>

    <!-- Forecast Section -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-col gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-100 text-violet-700">
                    <x-icon name="trending-up" class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Peramalan Pemakaian Air Harian (7 Hari Ke Depan)</h2>
                    <p class="text-xs text-slate-500">
                        @if ($forecastData['is_eligible'])
                            Dihitung menggunakan Weighted Moving Average &amp; Damped Trend dari {{ $forecastData['valid_days_count'] }} hari data pemakaian valid (maks. 60 hari terakhir)
                        @else
                            Membutuhkan minimal {{ $forecastData['required_days'] }} hari data pemakaian harian valid agar hasil peramalan akurat
                        @endif
                    </p>
                </div>
            </div>

            @if ($forecastData['is_eligible'])
                <span class="inline-flex items-center gap-1.5 self-start rounded-full px-3 py-1 text-xs font-semibold {{ $forecastData['trend_direction'] === 'naik' ? 'bg-rose-100 text-rose-700' : ($forecastData['trend_direction'] === 'turun' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">
                    Tren: {{ ucfirst($forecastData['trend_direction']) }}
                    ({{ $forecastData['trend_slope'] >= 0 ? '+' : '' }}{{ number_format($forecastData['trend_slope'], 2, ',', '.') }} m³/hari)
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    <x-icon name="clock" class="h-3.5 w-3.5" />
                    <span>Data: {{ $forecastData['valid_days_count'] }} / {{ $forecastData['required_days'] }} Hari</span>
                </span>
            @endif
        </div>

        @if ($forecastData['is_eligible'])
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-violet-200 bg-violet-50/60 p-4">
                    <p class="text-xs font-semibold text-violet-700 uppercase">Perkiraan Pemakaian Besok</p>
                    <p class="mt-1.5 text-2xl font-bold text-violet-900">
                        {{ number_format($forecastData['next_day_forecast'], 2, ',', '.') }}
                        <span class="text-sm font-normal text-violet-700">m³</span>
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <p class="text-xs font-semibold text-slate-600 uppercase">Rata-rata Pemakaian Harian</p>
                    <p class="mt-1.5 text-2xl font-bold text-slate-900">
                        {{ number_format($forecastData['average_daily_usage'], 2, ',', '.') }}
                        <span class="text-sm font-normal text-slate-500">m³</span>
                    </p>
                </div>

                <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-4">
                    <p class="text-xs font-semibold text-sky-700 uppercase">Proyeksi Total 7 Hari Ke Depan</p>
                    <p class="mt-1.5 text-2xl font-bold text-sky-900">
                        {{ number_format($forecastData['weekly_forecast_total'], 2, ',', '.') }}
                        <span class="text-sm font-normal text-sky-700">m³</span>
                    </p>
                </div>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-12">
                <div class="h-72 lg:col-span-8">
                    <canvas id="adminForecastChart" data-chart='@json($forecastData)'></canvas>
                </div>

                <div class="overflow-hidden rounded-xl border border-slate-200 lg:col-span-4">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Tanggal</th>
                                <th class="px-4 py-2.5 text-right">Estimasi Pemakaian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($forecastData['forecast_rows'] as $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-2.5 font-medium text-slate-700">{{ $row['label'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-violet-700">
                                        {{ number_format($row['predicted_usage'], 2, ',', '.') }} m³
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            @php
                $progressPercent = min(100, (int) round(($forecastData['valid_days_count'] / max(1, $forecastData['required_days'])) * 100));
            @endphp
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50/70 p-6 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                    <x-icon name="clock" class="h-6 w-6" />
                </div>
                <h3 class="mt-3 text-base font-bold text-slate-900">
                    Data Belum Memenuhi Persyaratan Peramalan
                </h3>
                <p class="mx-auto mt-1 max-w-xl text-sm text-slate-600">
                    Fitur peramalan pemakaian harian membutuhkan minimal <strong>{{ $forecastData['required_days'] }} hari</strong> data pemakaian harian yang valid (memiliki catatan hari ini dan hari kemarin). Saat ini baru tersedia <strong>{{ $forecastData['valid_days_count'] }} hari</strong> data valid.
                </p>
                <div class="mx-auto mt-4 max-w-md">
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-amber-200/70">
                        <div class="h-full rounded-full bg-amber-500 transition-all" style="width: {{ $progressPercent }}%"></div>
                    </div>
                    <p class="mt-1.5 text-xs font-medium text-amber-800">
                        Progres kelengkapan data: {{ $forecastData['valid_days_count'] }} dari {{ $forecastData['required_days'] }} hari ({{ $progressPercent }}%)
                    </p>
                </div>
            </div>
        @endif
    </div>

    <!-- Per-Meter Accumulation Breakdown Table -->
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-lg font-bold text-slate-900">
                Ringkasan Hasil Akhir Akumulasi per Titik Meteran ({{ $summary['reference_date']->format('d M Y') }})
            </h2>
            <p class="text-xs text-slate-500">
                Menampilkan rincian meteran hari kemarin, meteran hari ini, dan hasil akhir akumulasi per titik meteran.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Titik Meteran</th>
                        <th class="px-6 py-3.5 text-left">Lokasi</th>
                        <th class="px-6 py-3.5 text-right">Meter Kemarin</th>
                        <th class="px-6 py-3.5 text-right">Meter Hari Ini</th>
                        <th class="px-6 py-3.5 text-right">Hasil Akhir Akumulasi (Kemarin + Hari Ini)</th>
                        <th class="px-6 py-3.5 text-right">Selisih</th>
                        <th class="px-6 py-3.5 text-right">Total Kumulatif</th>
                        <th class="px-6 py-3.5 text-center">Status Hari Ini</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($perMeterBreakdown as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5">
                                <span class="font-bold text-slate-900">{{ $row['meter']->code }}</span>
                                <span class="block text-xs text-slate-500">{{ $row['meter']->name }}</span>
                            </td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $row['meter']->location }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-600">
                                {{ number_format($row['yesterday_value'], 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold text-sky-600">
                                {{ number_format($row['today_value'], 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap bg-emerald-50/50 px-6 py-3.5 text-right font-bold text-emerald-700">
                                {{ number_format($row['accumulated_yesterday_today'], 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right text-xs font-semibold {{ $row['difference'] >= 0 ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ $row['difference'] >= 0 ? '+' : '' }}{{ number_format($row['difference'], 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-medium text-slate-800">
                                {{ number_format($row['cumulative_total'], 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-center">
                                @if ($row['today_reading'])
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        Tercatat ({{ $row['today_reading']->user->name }})
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                                        Belum Dicatat
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- All Daily Readings Table -->
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-col gap-2 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Data Meter Harian</h2>
                <p class="text-xs text-slate-500">Daftar lengkap seluruh pencatatan meteran air harian beserta hasil akhir akumulasi dan status verifikasi.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Tanggal</th>
                        <th class="px-6 py-3.5 text-left">Titik Meteran</th>
                        <th class="px-6 py-3.5 text-left">Pelapor</th>
                        <th class="px-6 py-3.5 text-right">Meter Kemarin</th>
                        <th class="px-6 py-3.5 text-right">Meter Hari Ini</th>
                        <th class="px-6 py-3.5 text-right">Hasil Akhir Akumulasi</th>
                        <th class="px-6 py-3.5 text-right">Total Kumulatif</th>
                        <th class="px-6 py-3.5 text-center">Verifikasi</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($readings as $reading)
                        <tr class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-6 py-3.5 font-medium text-slate-900">
                                {{ $reading->recorded_date->format('d M Y') }}
                            </td>
                            <td class="px-6 py-3.5">
                                <span class="font-semibold text-slate-900">{{ $reading->waterMeter->code }}</span>
                                <span class="block text-xs text-slate-500">{{ $reading->waterMeter->name }}</span>
                            </td>
                            <td class="px-6 py-3.5 text-slate-700">
                                {{ $reading->user->name }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-600">
                                {{ number_format((float) $reading->getAttribute('yesterday_meter'), 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold text-sky-600">
                                {{ number_format((float) $reading->meter_value, 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap bg-emerald-50/40 px-6 py-3.5 text-right font-bold text-emerald-700">
                                {{ number_format((float) $reading->getAttribute('accumulated_yesterday_today'), 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-700">
                                {{ number_format((float) $reading->getAttribute('cumulative_total'), 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-center">
                                <form method="POST" action="{{ route('admin.readings.verify', $reading) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold transition {{ $reading->isVerified() ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-amber-100 text-amber-700 hover:bg-amber-200' }}"
                                    >
                                        {{ $reading->isVerified() ? 'Terverifikasi' : 'Verifikasi' }}
                                    </button>
                                </form>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        data-reading="{{ json_encode([
                                            'id' => $reading->id,
                                            'water_meter_id' => $reading->water_meter_id,
                                            'recorded_date' => $reading->recorded_date->toDateString(),
                                            'meter_value' => (float) $reading->meter_value,
                                            'notes' => $reading->notes ?? '',
                                        ]) }}"
                                        onclick="openAdminEditModal(JSON.parse(this.dataset.reading))"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.readings.destroy', $reading) }}" onsubmit="return confirm('Hapus data meter harian ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-10 text-center text-sm text-slate-500">
                                Belum ada data meter harian untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($readings->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">
                {{ $readings->links() }}
            </div>
        @endif
    </div>

    <!-- Master Water Meters Management -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar Titik Meteran Air</h2>
                <p class="text-xs text-slate-500">Aktifkan atau nonaktifkan titik meteran untuk pencatatan harian</p>
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($meters as $meter)
                <div class="flex items-center justify-between rounded-xl border border-slate-200 p-3.5">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900">{{ $meter->code }} - {{ $meter->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $meter->location }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.meters.toggle', $meter) }}">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold transition {{ $meter->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}"
                        >
                            {{ $meter->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Admin Create Reading Modal -->
<div id="adminCreateReadingModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Tambah Data Meter Harian</h3>
            <button type="button" onclick="closeAdminModal('adminCreateReadingModal')" class="text-xl text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.readings.store') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700">Titik Meteran</label>
                <select name="water_meter_id" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($meters->where('is_active', true) as $meter)
                        <option value="{{ $meter->id }}">{{ $meter->code }} - {{ $meter->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Tanggal</label>
                    <input name="recorded_date" type="date" value="{{ $referenceDate->toDateString() }}" max="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Nilai Meter (m³)</label>
                    <input name="meter_value" type="number" step="0.01" min="0" required placeholder="15.50" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Catatan (Opsional)</label>
                <textarea name="notes" rows="2" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeAdminModal('adminCreateReadingModal')" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Admin Edit Reading Modal -->
<div id="adminEditReadingModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Edit Data Meter Harian</h3>
            <button type="button" onclick="closeAdminModal('adminEditReadingModal')" class="text-xl text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form id="adminEditReadingForm" method="POST" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="admin_edit_water_meter_id" class="block text-sm font-medium text-slate-700">Titik Meteran</label>
                <select id="admin_edit_water_meter_id" name="water_meter_id" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($meters as $meter)
                        <option value="{{ $meter->id }}">{{ $meter->code }} - {{ $meter->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="admin_edit_recorded_date" class="block text-sm font-medium text-slate-700">Tanggal</label>
                    <input id="admin_edit_recorded_date" name="recorded_date" type="date" max="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="admin_edit_meter_value" class="block text-sm font-medium text-slate-700">Nilai Meter (m³)</label>
                    <input id="admin_edit_meter_value" name="meter_value" type="number" step="0.01" min="0" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="admin_edit_notes" class="block text-sm font-medium text-slate-700">Catatan</label>
                <textarea id="admin_edit_notes" name="notes" rows="2" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeAdminModal('adminEditReadingModal')" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Admin Create Water Meter Modal -->
<div id="adminCreateMeterModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Tambah Titik Meteran Baru</h3>
            <button type="button" onclick="closeAdminModal('adminCreateMeterModal')" class="text-xl text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.meters.store') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700">Kode Meteran</label>
                <input name="code" type="text" required placeholder="Contoh: MTR-005" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Nama Titik Meteran</label>
                <input name="name" type="text" required placeholder="Contoh: Blok C Hunian" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Lokasi</label>
                <input name="location" type="text" required placeholder="Contoh: Area Selatan - Blok C" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeAdminModal('adminCreateMeterModal')" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan Meteran</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openAdminModal(id) {
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function closeAdminModal(id) {
        const el = document.getElementById(id);
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function openAdminEditModal(data) {
        const form = document.getElementById('adminEditReadingForm');
        form.action = `{{ url('/admin/readings') }}/${data.id}`;
        document.getElementById('admin_edit_water_meter_id').value = data.water_meter_id;
        document.getElementById('admin_edit_recorded_date').value = data.recorded_date;
        document.getElementById('admin_edit_meter_value').value = data.meter_value;
        document.getElementById('admin_edit_notes').value = data.notes || '';
        openAdminModal('adminEditReadingModal');
    }
</script>
@endpush
@endsection
