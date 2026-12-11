@extends('layouts.app')

@section('title', 'Monitoring Air Realtime - Admin')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                    <span id="livePulseDot" class="h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span>
                    <span id="liveStatusText">LIVE (Simulasi)</span>
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                    <x-icon name="clock" class="h-3.5 w-3.5" />
                    <span>Menunggu Pengadaan Alat IoT</span>
                </span>
            </div>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">
                Dashboard Monitoring Air Realtime
            </h1>
            <p class="text-sm text-slate-500">
                Pemantauan parameter standar <strong>Tuya Smart Water Meter</strong>: Total Volume (m³), Debit Aliran (L/menit), Status Katup (Valve), dan Baterai secara langsung.
            </p>
        </div>

        <div class="flex w-full flex-col gap-2.5 sm:w-auto sm:flex-row sm:items-center">
            <select
                id="realtimeMeterFilter"
                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-sky-500 focus:outline-none sm:w-auto"
            >
                <option value="">Semua Titik Meteran</option>
                @foreach ($meters as $meter)
                    <option value="{{ $meter->id }}">{{ $meter->code }} - {{ $meter->name }}</option>
                @endforeach
            </select>

            <button
                id="toggleRealtimeBtn"
                type="button"
                onclick="toggleRealtimePolling()"
                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 sm:w-auto"
            >
                <x-icon name="refresh" class="h-4 w-4" />
                <span id="toggleRealtimeLabel">Jeda Live</span>
            </button>
        </div>
    </div>

    {{-- Simulation Notice Banner --}}
    <div class="flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50/80 px-5 py-4 text-sm text-sky-900">
        <x-icon name="gauge" class="mt-0.5 h-5 w-5 shrink-0 text-sky-600" />
        <div>
            <p class="font-semibold">Mode Simulasi Telemetri Sensor Aktif</p>
            <p class="mt-0.5 text-xs text-sky-800">
                Karena pengadaan perangkat keras sensor IoT masih dalam proses, data aliran air pada halaman ini disimulasikan secara realtime setiap 3 detik dan siap dihubungkan ke perangkat fisik saat alat tersedia.
            </p>
        </div>
    </div>



    {{-- 4 Realtime KPI Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Total Debit Aliran</p>
                <x-icon name="droplet" class="h-4 w-4 text-sky-600" />
            </div>
            <p class="mt-2.5 text-3xl font-bold text-sky-600">
                <span id="kpiTotalFlow">{{ number_format($initialFeed['summary']['total_flow_rate'], 2, ',', '.') }}</span>
                <span class="text-sm font-normal text-slate-500">L/mnt</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Pembaruan terakhir: <span id="kpiLastUpdate">{{ $initialFeed['time_label'] }}</span></p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Status Katup (Valve)</p>
                <x-icon name="gauge" class="h-4 w-4 text-indigo-600" />
            </div>
            <p class="mt-2.5 text-3xl font-bold text-slate-900">
                <span id="kpiOpenValves">{{ $initialFeed['summary']['open_valves'] }}</span>
                <span class="text-sm font-normal text-slate-500">/ <span id="kpiActiveSensors">{{ $initialFeed['summary']['active_sensors'] }}</span> Terbuka</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Semua perangkat Tuya online (simulasi)</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Rata-rata Baterai</p>
                <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" />
            </div>
            <p class="mt-2.5 text-3xl font-bold text-emerald-600">
                <span id="kpiAvgBattery">{{ $initialFeed['summary']['avg_battery'] }}</span><span class="text-sm font-normal text-slate-500">%</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Status daya perangkat Tuya</p>
        </div>

        <div class="rounded-2xl bg-gradient-to-br from-sky-600 to-cyan-700 p-5 text-white shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-sky-100 uppercase">Total Stand Meter</p>
                <x-icon name="layers" class="h-4 w-4 text-sky-100" />
            </div>
            <p class="mt-2.5 text-3xl font-bold">
                <span id="kpiTotalWater">{{ number_format($initialFeed['summary']['total_water_m3'], 3, ',', '.') }}</span>
                <span class="text-sm font-normal text-sky-100">m³</span>
            </p>
            <p class="mt-1 text-xs text-sky-100/90">Akumulasi stand meter seluruh titik</p>
        </div>
    </div>

    {{-- Live Streaming Chart --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6">
        <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900 sm:text-lg">Grafik Telemetri Tuya Water Meter Realtime</h2>
                <p class="text-xs text-slate-500">Menampilkan 20 titik pembaruan terakhir untuk Debit Aliran (L/menit) &amp; Total Stand Meter (m³)</p>
            </div>
        </div>
        <div class="h-64 sm:h-80">
            <canvas id="realtimeFlowChart"></canvas>
        </div>
    </div>

    {{-- Live Per-Meter Sensor Table --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-4 py-3.5 sm:px-6 sm:py-4">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Status Perangkat Tuya per Titik Meteran (Realtime)</h2>
            <p class="text-xs text-slate-500">Data diperbarui otomatis setiap 3 detik</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left sm:px-6 sm:py-3.5">Titik Meteran</th>
                        <th class="px-4 py-3 text-left sm:px-6 sm:py-3.5">Lokasi</th>
                        <th class="px-4 py-3 text-right sm:px-6 sm:py-3.5">Stand Meter (m³)</th>
                        <th class="px-4 py-3 text-right sm:px-6 sm:py-3.5">Debit Aliran</th>
                        <th class="px-4 py-3 text-center sm:px-6 sm:py-3.5">Katup (Valve)</th>
                        <th class="px-4 py-3 text-right sm:px-6 sm:py-3.5">Baterai</th>
                        <th class="px-4 py-3 text-right sm:px-6 sm:py-3.5">Ping Terakhir</th>
                    </tr>
                </thead>
                <tbody id="realtimeMeterTableBody" class="divide-y divide-slate-100 bg-white">
                    @foreach ($initialFeed['meters'] as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5">
                                <span class="font-bold text-slate-900">{{ $row['code'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $row['name'] }}</span>
                            </td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $row['location'] }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-bold text-slate-900">
                                {{ number_format($row['total_water'], 3, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold text-sky-600">
                                {{ number_format($row['flow_rate'], 2, ',', '.') }} L/mnt
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $row['valve_state'] === 'Terbuka' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $row['valve_state'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-700">
                                {{ $row['battery_percentage'] }}%
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-mono text-xs text-slate-500">
                                {{ $row['last_ping'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===== SECTION 2: PEMAKAIAN METER AIR HARIAN ===== --}}
    <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-xs sm:px-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">
                    <x-icon name="calendar" class="mr-1 inline h-4 w-4 text-indigo-600" /> Pemakaian Air Harian (Pencatatan Manual)
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Data dari pencatatan petugas — selisih meter hari ini vs kemarin per titik.
                    Tanggal referensi: <strong>{{ $dailySummary['reference_date']->translatedFormat('d F Y') }}</strong>
                </p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                <x-icon name="chart-bar" class="h-3.5 w-3.5" /> Lihat Analitik Lengkap
            </a>
        </div>
    </div>

    {{-- Daily KPI Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Total pemakaian hari ini --}}
        <div class="rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-700 p-5 text-white shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-indigo-100 uppercase">Total Pemakaian Hari Ini</p>
                <x-icon name="droplet" class="h-4 w-4 text-indigo-100" />
            </div>
            <p class="mt-2.5 text-3xl font-bold">
                {{ number_format($dailySummary['difference'], 2, ',', '.') }}
                <span class="text-sm font-normal text-indigo-100">m³</span>
            </p>
            <p class="mt-1 text-xs text-indigo-100/90">Selisih total meter (hari ini − kemarin)</p>
        </div>

        {{-- Meter tercatat hari ini --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Meteran Tercatat</p>
                <x-icon name="clipboard" class="h-4 w-4 text-indigo-500" />
            </div>
            <p class="mt-2.5 text-3xl font-bold text-slate-900">
                {{ $dailySummary['recorded_meters_today'] }}
                <span class="text-sm font-normal text-slate-500">/ {{ $dailySummary['total_active_meters'] }}</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Titik meteran aktif sudah dicatat hari ini</p>
        </div>

        {{-- Stand meter hari ini --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Stand Meter Hari Ini</p>
                <x-icon name="gauge" class="h-4 w-4 text-sky-500" />
            </div>
            <p class="mt-2.5 text-3xl font-bold text-sky-700">
                {{ number_format($dailySummary['today_total'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Total angka meter seluruh titik hari ini</p>
        </div>

        {{-- Stand meter kemarin --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Stand Meter Kemarin</p>
                <x-icon name="calendar" class="h-4 w-4 text-slate-400" />
            </div>
            <p class="mt-2.5 text-3xl font-bold text-slate-600">
                {{ number_format($dailySummary['yesterday_total'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $dailySummary['yesterday_date']->translatedFormat('d F Y') }}</p>
        </div>
    </div>

    {{-- Per-meter daily breakdown table --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-4 py-3.5 sm:px-6 sm:py-4">
            <h2 class="text-base font-bold text-slate-900 sm:text-lg">Pemakaian Harian per Titik Meteran</h2>
            <p class="text-xs text-slate-500">Rumus: Pemakaian = Meter Hari Ini − Meter Kemarin</p>
        </div>
        @if ($perMeterBreakdown->isEmpty())
            <div class="flex flex-col items-center gap-3 py-16 text-slate-400">
                <x-icon name="clipboard" class="h-10 w-10 opacity-40" />
                <p class="text-sm font-medium">Belum ada data pencatatan meter untuk hari ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                        <tr>
                            <th class="px-4 py-3 text-left sm:px-6 sm:py-3.5">Titik Meteran</th>
                            <th class="px-4 py-3 text-left sm:px-6 sm:py-3.5">Lokasi</th>
                            <th class="px-4 py-3 text-right sm:px-6 sm:py-3.5">Stand Kemarin</th>
                            <th class="px-4 py-3 text-right sm:px-6 sm:py-3.5">Stand Hari Ini</th>
                            <th class="px-4 py-3 text-right sm:px-6 sm:py-3.5">Pemakaian</th>
                            <th class="px-4 py-3 text-center sm:px-6 sm:py-3.5">Status Verifikasi</th>
                            <th class="px-4 py-3 text-left sm:px-6 sm:py-3.5">Petugas Pencatat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($perMeterBreakdown as $row)
                            @php
                                $usage = $row['difference'];
                                $usageColor = $usage > 0 ? 'text-indigo-700 font-bold' : ($usage < 0 ? 'text-red-600 font-bold' : 'text-slate-500');
                                $hasToday = $row['today_reading'] !== null;
                                $isVerified = $hasToday && $row['today_reading']->verified_at !== null;
                                $petugas = $hasToday ? $row['today_reading']->user?->name : null;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-3.5">
                                    <span class="font-bold text-slate-900">{{ $row['meter']->code }}</span>
                                    <span class="block text-xs text-slate-500">{{ $row['meter']->name }}</span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-600">{{ $row['meter']->location }}</td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-500">
                                    @if ($row['yesterday_value'] > 0)
                                        {{ number_format($row['yesterday_value'], 2, ',', '.') }} m³
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-800">
                                    @if ($hasToday)
                                        {{ number_format($row['today_value'], 2, ',', '.') }} m³
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-right {{ $usageColor }}">
                                    @if ($hasToday && $row['yesterday_value'] > 0)
                                        {{ $usage >= 0 ? '+' : '' }}{{ number_format($usage, 2, ',', '.') }} m³
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-3.5 text-center">
                                    @if (! $hasToday)
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-500">Belum Dicatat</span>
                                    @elseif ($isVerified)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                            <x-icon name="check-circle" class="h-3 w-3" /> Terverifikasi
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Menunggu</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-slate-600">
                                    {{ $petugas ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    const feedUrl = @json(route('admin.realtime.feed'));
    const initialData = @json($initialFeed);
    let isPolling = true;
    let pollTimer = null;
    let realtimeChart = null;

    function formatIdNumber(num, decimals = 2) {
        return Number(num).toLocaleString('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    }

    function initRealtimeChart() {
        const canvas = document.getElementById('realtimeFlowChart');
        if (!canvas || !window.Chart) return;

        realtimeChart = new window.Chart(canvas, {
            type: 'line',
            data: {
                labels: [initialData.time_label],
                datasets: [
                    {
                        label: 'Total Debit Aliran (L/mnt)',
                        data: [initialData.summary.total_flow_rate],
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(14, 165, 233, 0.14)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.35,
                        fill: true,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Total Stand Meter (m³)',
                        data: [initialData.summary.total_water_m3],
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.08)',
                        borderWidth: 2,
                        borderDash: [5, 4],
                        pointRadius: 3,
                        tension: 0.35,
                        fill: false,
                        yAxisID: 'y1',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 250 },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, padding: 14, font: { size: 12 } },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        title: { display: true, text: 'Debit (L/mnt)' },
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: false,
                        grid: { drawOnChartArea: false },
                        title: { display: true, text: 'Stand Meter (m³)' },
                    },
                },
            },
        });
    }

    function updateRealtimeUi(payload) {
        document.getElementById('kpiTotalFlow').textContent = formatIdNumber(payload.summary.total_flow_rate, 2);
        document.getElementById('kpiOpenValves').textContent = payload.summary.open_valves;
        document.getElementById('kpiActiveSensors').textContent = payload.summary.active_sensors;
        document.getElementById('kpiAvgBattery').textContent = payload.summary.avg_battery;
        document.getElementById('kpiTotalWater').textContent = formatIdNumber(payload.summary.total_water_m3, 3);
        document.getElementById('kpiLastUpdate').textContent = payload.time_label;

        if (realtimeChart) {
            const labels = realtimeChart.data.labels;
            const flowData = realtimeChart.data.datasets[0].data;
            const waterData = realtimeChart.data.datasets[1].data;

            labels.push(payload.time_label);
            flowData.push(payload.summary.total_flow_rate);
            waterData.push(payload.summary.total_water_m3);

            if (labels.length > 20) {
                labels.shift();
                flowData.shift();
                waterData.shift();
            }
            realtimeChart.update();
        }

        const tbody = document.getElementById('realtimeMeterTableBody');
        tbody.innerHTML = payload.meters.map((row) => {
            const valveClass = row.valve_state === 'Terbuka'
                ? 'bg-emerald-100 text-emerald-700'
                : 'bg-slate-200 text-slate-700';
            return `
                <tr class="hover:bg-slate-50/70">
                    <td class="px-6 py-3.5">
                        <span class="font-bold text-slate-900">${row.code}</span>
                        <span class="block text-xs text-slate-500">${row.name}</span>
                    </td>
                    <td class="px-6 py-3.5 text-slate-600">${row.location}</td>
                    <td class="whitespace-nowrap px-6 py-3.5 text-right font-bold text-slate-900">
                        ${formatIdNumber(row.total_water, 3)} m³
                    </td>
                    <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold text-sky-600">
                        ${formatIdNumber(row.flow_rate, 2)} L/mnt
                    </td>
                    <td class="whitespace-nowrap px-6 py-3.5 text-center">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${valveClass}">
                            ${row.valve_state}
                        </span>
                    </td>
                    <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-700">
                        ${row.battery_percentage}%
                    </td>
                    <td class="whitespace-nowrap px-6 py-3.5 text-right font-mono text-xs text-slate-500">
                        ${row.last_ping}
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function fetchTelemetry() {
        if (!isPolling) return;
        const meterId = document.getElementById('realtimeMeterFilter').value;
        const url = meterId ? `${feedUrl}?water_meter_id=${encodeURIComponent(meterId)}` : feedUrl;

        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                updateRealtimeUi(data);
            }
        } catch (err) {
            console.error('Gagal mengambil data telemetri:', err);
        }
    }

    function toggleRealtimePolling() {
        isPolling = !isPolling;
        const dot = document.getElementById('livePulseDot');
        const statusText = document.getElementById('liveStatusText');
        const btnLabel = document.getElementById('toggleRealtimeLabel');

        if (isPolling) {
            dot.classList.add('animate-pulse', 'bg-emerald-500');
            dot.classList.remove('bg-slate-400');
            statusText.textContent = 'LIVE (Simulasi)';
            btnLabel.textContent = 'Jeda Live';
            fetchTelemetry();
        } else {
            dot.classList.remove('animate-pulse', 'bg-emerald-500');
            dot.classList.add('bg-slate-400');
            statusText.textContent = 'JEDA';
            btnLabel.textContent = 'Lanjutkan Live';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initRealtimeChart();
        document.getElementById('realtimeMeterFilter').addEventListener('change', fetchTelemetry);
        pollTimer = setInterval(fetchTelemetry, 3000);
    });
</script>
@endpush
@endsection
