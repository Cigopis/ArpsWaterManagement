@extends('layouts.app')

@section('title', 'Dashboard User - Pencatatan Meteran Air Harian')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-700">
                Portal User / Petugas Pencatat
            </span>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">
                Pencatatan Meteran Air Harian
            </h1>
            <p class="text-sm text-slate-500">
                Halo, <span class="font-semibold text-slate-700">{{ auth()->user()->name }}</span> &bull; Tanggal hari ini: {{ $today->format('d M Y') }}
            </p>
        </div>

        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm shadow-xs">
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
            <span class="text-slate-600">Tercatat hari ini:</span>
            <span class="font-bold text-slate-900">{{ $todayReadingsByMeter->count() }} / {{ $meters->count() }} Meter</span>
        </div>
    </div>

    <!-- User KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Catatan Anda Kemarin</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">
                {{ number_format($userSummary['yesterday_total'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $yesterday->format('d M Y') }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Catatan Anda Hari Ini</p>
            <p class="mt-2 text-2xl font-bold text-sky-600">
                {{ number_format($userSummary['today_total'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $today->format('d M Y') }}</p>
        </div>

        <div class="rounded-2xl bg-gradient-to-br from-sky-600 to-cyan-700 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold tracking-wide text-sky-100 uppercase">Akumulasi Kemarin + Hari Ini</p>
            <p class="mt-2 text-2xl font-bold">
                {{ number_format($userSummary['accumulated_yesterday_today'], 2, ',', '.') }}
                <span class="text-sm font-normal text-sky-100">m³</span>
            </p>
            <p class="mt-1 text-xs text-sky-100/90">Total catatan Anda kemarin &amp; hari ini</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Total Catatan Anda</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">
                {{ number_format($userSummary['overall_cumulative'], 2, ',', '.') }}
                <span class="text-sm font-normal text-slate-500">m³</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Akumulasi seluruh riwayat input Anda</p>
        </div>
    </div>

    <!-- Main Form + Checklist & Chart -->
    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Input Form -->
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-5">
            <h2 class="text-lg font-bold text-slate-900">Input Meteran Air Harian</h2>
            <p class="mt-0.5 text-xs text-slate-500">Pilih titik meteran dan masukkan angka meteran hari ini (m³).</p>

            <form method="POST" action="{{ route('user.readings.store') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="user_water_meter_id" class="block text-sm font-medium text-slate-700">Titik Meteran</label>
                    <select
                        id="user_water_meter_id"
                        name="water_meter_id"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none"
                    >
                        @foreach ($meters as $meter)
                            <option
                                value="{{ $meter->id }}"
                                @selected((string) old('water_meter_id') === (string) $meter->id || (! old('water_meter_id') && ! $todayReadingsByMeter->has($meter->id)))
                            >
                                {{ $meter->code }} - {{ $meter->name }} ({{ $meter->location }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="user_recorded_date" class="block text-sm font-medium text-slate-700">Tanggal Pencatatan</label>
                        <input
                            id="user_recorded_date"
                            name="recorded_date"
                            type="date"
                            value="{{ old('recorded_date', $today->toDateString()) }}"
                            max="{{ $today->toDateString() }}"
                            required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="user_meter_value" class="block text-sm font-medium text-slate-700">Meteran Hari Ini (m³)</label>
                        <input
                            id="user_meter_value"
                            name="meter_value"
                            type="number"
                            step="0.01"
                            min="0"
                            value="{{ old('meter_value') }}"
                            required
                            placeholder="Contoh: 12.50"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none"
                        >
                    </div>
                </div>

                <!-- Live Accumulation Preview -->
                <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-4">
                    <p class="text-xs font-semibold text-sky-800 uppercase">Pratinjau Akumulasi Otomatis</p>
                    <div class="mt-2 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-lg bg-white p-2.5 shadow-2xs">
                            <span class="block text-[11px] text-slate-500">Kemarin</span>
                            <span id="previewYesterday" class="mt-0.5 block text-sm font-bold text-slate-800">0.00 m³</span>
                        </div>
                        <div class="rounded-lg bg-white p-2.5 shadow-2xs">
                            <span class="block text-[11px] text-slate-500">Hari Ini</span>
                            <span id="previewToday" class="mt-0.5 block text-sm font-bold text-sky-600">0.00 m³</span>
                        </div>
                        <div class="rounded-lg bg-emerald-600 p-2.5 text-white shadow-2xs">
                            <span class="block text-[11px] text-emerald-100">Hasil Akhir</span>
                            <span id="previewAccumulated" class="mt-0.5 block text-sm font-bold">0.00 m³</span>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="user_notes" class="block text-sm font-medium text-slate-700">Catatan Lapangan (Opsional)</label>
                    <textarea
                        id="user_notes"
                        name="notes"
                        rows="2"
                        placeholder="Contoh: Tekanan air stabil, meteran bersih..."
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 focus:outline-none"
                    >{{ old('notes') }}</textarea>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700"
                >
                    Simpan Catatan Meteran Harian
                </button>
            </form>
        </div>

        <!-- Right Column: Today's Status + User Trend Chart -->
        <div class="space-y-6 lg:col-span-7">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Status Pencatatan Meteran Hari Ini</h2>
                        <p class="text-xs text-slate-500">Klik tombol pilih pada meteran yang belum dicatat untuk mengisi cepat</p>
                    </div>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($meters as $meter)
                        @php
                            $todayReading = $todayReadingsByMeter->get($meter->id);
                            $yesterdayVal = (float) ($yesterdayReadingsByMeter->get($meter->id) ?? 0);
                        @endphp
                        <div class="flex items-center justify-between rounded-xl border p-3.5 {{ $todayReading ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/50' }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-white px-1.5 py-0.5 text-[11px] font-bold text-slate-700 ring-1 ring-slate-200">{{ $meter->code }}</span>
                                    <span class="truncate text-sm font-semibold text-slate-900">{{ $meter->name }}</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    Kemarin: <span class="font-medium text-slate-700">{{ number_format($yesterdayVal, 2, ',', '.') }} m³</span>
                                    @if ($todayReading)
                                        &bull; Hari ini: <span class="font-semibold text-emerald-700">{{ number_format((float) $todayReading->meter_value, 2, ',', '.') }} m³</span>
                                    @endif
                                </p>
                            </div>

                            @if ($todayReading)
                                <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                    Tercatat
                                </span>
                            @else
                                <button
                                    type="button"
                                    onclick="selectMeterForInput({{ $meter->id }})"
                                    class="shrink-0 rounded-lg bg-amber-500 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-amber-600"
                                >
                                    Catat
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Grafik Pencatatan Harian Anda (14 Hari)</h2>
                        <p class="text-xs text-slate-500">Perbandingan input harian &amp; akumulasi (kemarin + hari ini)</p>
                    </div>
                </div>
                <div class="h-64">
                    <canvas id="userMeterChart" data-chart='@json($userChart)'></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- History Table -->
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-col gap-2 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Riwayat Pencatatan Anda</h2>
                <p class="text-xs text-slate-500">Catatan dapat diubah atau dihapus selama belum diverifikasi oleh Admin.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold tracking-wide text-slate-600 uppercase">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Tanggal</th>
                        <th class="px-6 py-3.5 text-left">Titik Meteran</th>
                        <th class="px-6 py-3.5 text-right">Meter Kemarin</th>
                        <th class="px-6 py-3.5 text-right">Meter Hari Ini</th>
                        <th class="px-6 py-3.5 text-right">Hasil Akhir Akumulasi</th>
                        <th class="px-6 py-3.5 text-center">Status</th>
                        <th class="px-6 py-3.5 text-left">Catatan</th>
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
                            <td class="whitespace-nowrap px-6 py-3.5 text-right text-slate-600">
                                {{ number_format((float) $reading->getAttribute('yesterday_meter'), 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-semibold text-sky-600">
                                {{ number_format((float) $reading->meter_value, 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right font-bold text-emerald-700">
                                {{ number_format((float) $reading->getAttribute('accumulated_yesterday_today'), 2, ',', '.') }} m³
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-center">
                                @if ($reading->isVerified())
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                        Terverifikasi
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                                        Menunggu Verifikasi
                                    </span>
                                @endif
                            </td>
                            <td class="max-w-xs truncate px-6 py-3.5 text-slate-500">
                                {{ $reading->notes ?: '-' }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right">
                                @if (! $reading->isVerified())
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
                                            onclick="openUserEditModal(JSON.parse(this.dataset.reading))"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100"
                                        >
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('user.readings.destroy', $reading) }}" onsubmit="return confirm('Hapus catatan meteran ini?')">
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
                                @else
                                    <span class="text-xs text-slate-400">Terkunci</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500">
                                Belum ada catatan meteran air yang Anda input.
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
</div>

<!-- User Edit Modal -->
<div id="userEditModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-slate-900">Edit Catatan Meteran</h3>
            <button type="button" onclick="closeUserEditModal()" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <form id="userEditForm" method="POST" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_water_meter_id" class="block text-sm font-medium text-slate-700">Titik Meteran</label>
                <select id="edit_water_meter_id" name="water_meter_id" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($meters as $meter)
                        <option value="{{ $meter->id }}">{{ $meter->code }} - {{ $meter->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_recorded_date" class="block text-sm font-medium text-slate-700">Tanggal</label>
                    <input id="edit_recorded_date" name="recorded_date" type="date" max="{{ $today->toDateString() }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="edit_meter_value" class="block text-sm font-medium text-slate-700">Nilai (m³)</label>
                    <input id="edit_meter_value" name="meter_value" type="number" step="0.01" min="0" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="edit_notes" class="block text-sm font-medium text-slate-700">Catatan</label>
                <textarea id="edit_notes" name="notes" rows="2" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeUserEditModal()" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const yesterdayMap = @json($yesterdayReadingsByMeter);
    const meterSelect = document.getElementById('user_water_meter_id');
    const meterInput = document.getElementById('user_meter_value');

    function updateAccumulationPreview() {
        const meterId = meterSelect.value;
        const yesterdayVal = parseFloat(yesterdayMap[meterId] ?? 0);
        const todayVal = parseFloat(meterInput.value || 0);
        const total = (isNaN(todayVal) ? 0 : todayVal) - yesterdayVal;

        document.getElementById('previewYesterday').textContent = `${yesterdayVal.toFixed(2)} m³`;
        document.getElementById('previewToday').textContent = `${(isNaN(todayVal) ? 0 : todayVal).toFixed(2)} m³`;
        document.getElementById('previewAccumulated').textContent = `${total.toFixed(2)} m³`;
    }

    function selectMeterForInput(meterId) {
        meterSelect.value = String(meterId);
        updateAccumulationPreview();
        meterInput.focus();
    }

    function openUserEditModal(data) {
        const modal = document.getElementById('userEditModal');
        const form = document.getElementById('userEditForm');
        form.action = `{{ url('/user/readings') }}/${data.id}`;
        document.getElementById('edit_water_meter_id').value = data.water_meter_id;
        document.getElementById('edit_recorded_date').value = data.recorded_date;
        document.getElementById('edit_meter_value').value = data.meter_value;
        document.getElementById('edit_notes').value = data.notes || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeUserEditModal() {
        const modal = document.getElementById('userEditModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    meterSelect.addEventListener('change', updateAccumulationPreview);
    meterInput.addEventListener('input', updateAccumulationPreview);
    updateAccumulationPreview();
</script>
@endpush
@endsection
