@extends('layouts.app')

@section('content')
    @php
        $ikonRingkasan = [
            'Total Kategori' => 'tag',
            'Total Barang' => 'box',
            'Barang Masuk' => 'arrow-down-circle',
            'Barang Keluar' => 'arrow-up-circle',
            'Stok Opname' => 'clipboard-check',
            'Permintaan Keluar' => 'file-text',
        ];
    @endphp

    <div class="grid gap-4">
        <section class="grid grid-cols-6 gap-3">
            @foreach ($ringkasan as $item)
                <div class="rounded-[12px] bg-white px-4 py-3 shadow-[0_1px_3px_rgba(0,0,0,0.08)] ring-1 ring-slate-200">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase leading-4 tracking-[0.24em] text-slate-400">{{ $item['label'] }}</p>
                            <div class="mt-2 text-[2rem] font-bold leading-none text-[#1e293b]">{{ $item['nilai'] }}</div>
                        </div>
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-slate-400">
                            @include('partials.icons.' . ($ikonRingkasan[$item['label']] ?? 'grid'))
                        </span>
                    </div>
                </div>
            @endforeach
        </section>

        <section class="grid grid-cols-12 gap-4">
            <div class="col-span-5 rounded-[12px] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.08)] ring-1 ring-slate-200">
                <div class="mb-3 flex items-center justify-between gap-4">
                    <h3 class="text-sm font-semibold text-[#1e293b]">Stok Terdikit</h3>
                    <a href="{{ route('barang') }}" class="text-xs font-semibold text-[#E8711A]">Lihat barang</a>
                </div>

                <div class="overflow-hidden rounded-xl border border-slate-200">
                    <table class="min-w-full text-left text-xs">
                        <thead class="bg-[#1e293b] text-white">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Barang</th>
                                <th class="px-3 py-2 font-semibold">Kategori</th>
                                <th class="px-3 py-2 font-semibold">Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($stokPerluPerhatian as $item)
                                <tr>
                                    <td class="px-3 py-2 font-medium leading-4 text-slate-900">{{ $item['nama'] }}</td>
                                    <td class="px-3 py-2 leading-4 text-slate-600">{{ $item['kategori'] }}</td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-red-100 px-2 text-[11px] font-semibold text-red-600">{{ $item['stok'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-span-7 grid gap-4">
                <div class="rounded-[12px] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.08)] ring-1 ring-slate-200">
                    <div class="mb-3 flex items-center justify-between gap-4">
                        <h3 class="text-sm font-semibold text-[#1e293b]">Aktivitas Terakhir</h3>
                        <a href="{{ route('barang-masuk') }}" class="text-xs font-semibold text-[#E8711A]">Lihat</a>
                    </div>

                    <div class="divide-y divide-slate-200">
                        @foreach ($aktivitasTerakhir as $item)
                            <div class="flex items-center gap-3 py-2 text-xs first:pt-0 last:pb-0">
                                <span class="inline-flex shrink-0 rounded-full px-2 py-0.5 font-semibold {{ $item['tipe'] === 'Masuk' ? 'bg-orange-100 text-[#E8711A]' : 'bg-slate-200 text-slate-600' }}">{{ $item['tipe'] }}</span>
                                <span class="shrink-0 font-semibold text-slate-900">{{ $item['modul'] }}</span>
                                <span class="shrink-0 text-slate-700">{{ $item['nama'] }}</span>
                                <span class="min-w-0 flex-1 truncate text-slate-700">{{ $item['sumber'] }}</span>
                                <span class="shrink-0 text-slate-400">{{ $item['tanggal'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-[12px] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.08)] ring-1 ring-slate-200">
                    <div class="mb-3 flex items-center justify-between gap-4">
                        <h3 class="text-sm font-semibold text-[#1e293b]">Log Terakhir</h3>
                        @if (auth()->user()->isManager() || auth()->user()->isAdmin())
                            <a href="{{ route('log-edit') }}" class="text-xs font-semibold text-[#E8711A]">Lihat</a>
                        @endif
                    </div>

                    <div class="divide-y divide-slate-200">
                        @foreach ($logTerakhir as $item)
                            <div class="flex items-center gap-3 py-2 text-xs first:pt-0 last:pb-0">
                                <span class="inline-flex shrink-0 rounded-full px-2 py-0.5 font-semibold {{ $item['aksi'] === 'Hapus' ? 'bg-red-100 text-red-600' : 'bg-slate-200 text-slate-600' }}">{{ $item['aksi'] }}</span>
                                <span class="shrink-0 font-semibold text-slate-900">{{ $item['tipe'] }}</span>
                                <span class="min-w-0 flex-1 truncate text-slate-700">{{ $item['nama'] }}</span>
                                <span class="shrink-0 text-slate-400">{{ $item['tanggal'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-[12px] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.08)] ring-1 ring-slate-200">
                    <div class="mb-3 flex items-center justify-between gap-4">
                        <h3 class="text-sm font-semibold text-[#1e293b]">{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? 'Permintaan Masuk' : 'Permintaan Saya' }}</h3>
                        <a href="{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? route('barang-keluar', ['status' => ['pending']]) : route('barang-keluar') }}" class="text-xs font-semibold text-[#E8711A]">Lihat</a>
                    </div>

                    @if (count($permintaanMasuk))
                        <div class="divide-y divide-slate-200">
                            @foreach ($permintaanMasuk as $item)
                                <div class="flex items-start gap-3 py-3 text-xs first:pt-0 last:pb-0">
                                    <span class="status-badge status-badge--{{ $item['status'] }}">{{ match($item['status']) { 'pending' => 'Pending', 'rejected' => 'Ditolak', default => 'Disetujui' } }}</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 text-slate-900">
                                            <span class="font-semibold">{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? $item['pengaju'] : $item['ulasan'] }}</span>
                                            <span class="text-slate-400">•</span>
                                            <span class="text-slate-500">{{ $item['jumlah_item'] }} item</span>
                                        </div>
                                        <div class="mt-1 truncate text-slate-600">{{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? $item['ulasan'] : ($item['ringkasan'] ?: '-') }}</div>
                                    </div>
                                    <span class="shrink-0 text-slate-400">{{ $item['tanggal'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">
                            {{ (auth()->user()->isManager() || auth()->user()->isAdmin()) ? 'Belum ada permintaan menunggu persetujuan.' : 'Belum ada permintaan yang dibuat.' }}
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-[12px] bg-white p-5 shadow-[0_1px_3px_rgba(0,0,0,0.08)] ring-1 ring-slate-200">
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="text-lg font-semibold text-[#1e293b]">Diagram Dana Pembelian</h3>
                </div>

                <div class="grid gap-3 xl:grid-cols-2">
                    <div class="w-full">
                        <label for="dashboard-chart-mode-select" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Tampilan Diagram</label>
                        <select id="dashboard-chart-mode-select" class="brand-input w-full bg-white">
                            <option value="tahunan">Tahunan</option>
                            <option value="bulanan">Bulanan</option>
                        </select>
                    </div>

                    <div class="w-full">
                        <label for="dashboard-chart-period-select" id="dashboard-chart-period-label" class="mb-2 block text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Periode</label>
                        <select id="dashboard-chart-period-select" class="brand-input w-full bg-white"></select>
                    </div>
                </div>
            </div>

            <div class="mt-5 grid gap-5 xl:grid-cols-[260px_minmax(0,1fr)] xl:items-start">
                <div class="rounded-2xl bg-slate-50 p-4 ring-1 ring-slate-200">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Ringkasan</p>
                    <div id="dashboard-chart-summary-label" class="mt-3 text-lg font-semibold text-[#1e293b]">Tahun {{ $grafikDanaBulanan['tahun_aktif'] }}</div>
                    <div id="dashboard-chart-summary-total" class="mt-2 text-[2rem] font-bold leading-none text-[#1e293b]">Rp {{ number_format($grafikDanaBulanan['data_per_tahun'][$grafikDanaBulanan['tahun_aktif']]['total_tahun'], 0, ',', '.') }}</div>
                </div>

                <div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="mb-3 flex items-center justify-between gap-4 text-xs text-slate-400">
                            <span id="dashboard-chart-axis-label">Grafik dana pembelian per bulan</span>
                            <span id="dashboard-chart-mode-label">Tahunan</span>
                        </div>
                        <div class="relative">
                            <div id="dashboard-chart-tooltip" class="pointer-events-none absolute z-10 hidden rounded-xl border border-orange-100 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-lg">
                                <div id="dashboard-chart-tooltip-label">-</div>
                                <div id="dashboard-chart-tooltip-total" class="mt-1 text-[#E8711A]">Rp 0</div>
                            </div>
                            <svg id="dashboard-dana-chart" viewBox="0 0 900 300" class="h-[260px] w-full"></svg>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        (() => {
            const payload = @json($grafikDanaBulanan);
            const svg = document.getElementById('dashboard-dana-chart');
            const modeSelect = document.getElementById('dashboard-chart-mode-select');
            const periodLabel = document.getElementById('dashboard-chart-period-label');
            const periodSelect = document.getElementById('dashboard-chart-period-select');
            const modeLabel = document.getElementById('dashboard-chart-mode-label');
            const axisLabel = document.getElementById('dashboard-chart-axis-label');
            const summaryLabel = document.getElementById('dashboard-chart-summary-label');
            const summaryTotal = document.getElementById('dashboard-chart-summary-total');
            const tooltip = document.getElementById('dashboard-chart-tooltip');
            const tooltipLabel = document.getElementById('dashboard-chart-tooltip-label');
            const tooltipTotal = document.getElementById('dashboard-chart-tooltip-total');

            if (!svg || !modeSelect || !periodLabel || !periodSelect || !modeLabel || !axisLabel || !summaryLabel || !summaryTotal || !tooltip || !tooltipLabel || !tooltipTotal) {
                return;
            }

            let activeMode = payload.mode_aktif || 'tahunan';
            let activeYear = Number(payload.tahun_aktif || new Date().getFullYear());
            let activeMonth = Number(payload.bulan_aktif || 1);
            const width = 900;
            const height = 300;
            const padding = { top: 16, right: 18, bottom: 42, left: 18 };
            const chartHeight = height - padding.top - padding.bottom;
            const chartWidth = width - padding.left - padding.right;
            const formatRupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

            const getYearData = () => payload.data_per_tahun?.[activeYear] ?? { total_tahun: 0, series_tahunan: [], series_bulanan: {} };

            const syncPeriodOptions = () => {
                if (activeMode === 'bulanan') {
                    const yearData = getYearData();
                    const bulanTersedia = yearData.bulan_tersedia || [];

                    periodLabel.textContent = 'Pilih Bulan';

                    if (!bulanTersedia.includes(activeMonth)) {
                        activeMonth = bulanTersedia[0] || 1;
                    }

                    periodSelect.innerHTML = bulanTersedia.map((bulanNumber) => {
                        const selected = Number(bulanNumber) === activeMonth ? 'selected' : '';
                        const bulanLabel = (payload.labels_bulan || [])[bulanNumber - 1] || bulanNumber;
                        return `<option value="${bulanNumber}" ${selected}>${bulanLabel}</option>`;
                    }).join('');
                } else {
                    periodLabel.textContent = 'Pilih Tahun';
                    periodSelect.innerHTML = (payload.tahun_list || []).map((tahun) => {
                        const selected = Number(tahun) === activeYear ? 'selected' : '';
                        return `<option value="${tahun}" ${selected}>${tahun}</option>`;
                    }).join('');
                }
            };

            const getSeries = () => {
                const yearData = getYearData();

                if (activeMode === 'bulanan') {
                    return yearData.series_bulanan?.[activeMonth] ?? [];
                }

                return yearData.series_tahunan ?? [];
            };

            const updateSummary = (series) => {
                const total = series.reduce((sum, item) => sum + Number(item.total || 0), 0);

                if (activeMode === 'bulanan') {
                    const bulanLabel = payload.labels_bulan?.[activeMonth - 1] ?? '-';
                    summaryLabel.textContent = `${bulanLabel} ${activeYear}`;
                    axisLabel.textContent = 'Grafik dana pembelian per hari';
                    modeLabel.textContent = 'Bulanan';
                } else {
                    summaryLabel.textContent = `Tahun ${activeYear}`;
                    axisLabel.textContent = 'Grafik dana pembelian per bulan';
                    modeLabel.textContent = 'Tahunan';
                }

                summaryTotal.textContent = formatRupiah(total);
            };

            const showTooltip = (event, item) => {
                tooltipLabel.textContent = item.full_label;
                tooltipTotal.textContent = formatRupiah(item.total);
                tooltip.classList.remove('hidden');

                const bounds = svg.getBoundingClientRect();
                const left = Math.min(Math.max(event.clientX - bounds.left + 16, 12), bounds.width - 180);
                const top = Math.min(Math.max(event.clientY - bounds.top - 56, 8), bounds.height - 70);

                tooltip.style.left = `${left}px`;
                tooltip.style.top = `${top}px`;
            };

            const render = () => {
                tooltip.classList.add('hidden');

                modeSelect.value = activeMode;
                syncPeriodOptions();

                const series = getSeries();
                const maxValue = Math.max(...series.map(item => Number(item.total || 0)), 1);
                const step = chartWidth / Math.max(series.length, 1);
                const getY = (value) => padding.top + chartHeight - ((Number(value || 0) / maxValue) * chartHeight);

                updateSummary(series);

                const gridLines = [0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                    const y = padding.top + (chartHeight * ratio);
                    return `<line x1="${padding.left}" y1="${y}" x2="${width - padding.right}" y2="${y}" stroke="#e2e8f0" stroke-dasharray="4 6" />`;
                }).join('');

                const labels = series.map((item, index) => {
                    const x = padding.left + (step * index) + (step / 2);
                    const size = activeMode === 'bulanan' ? 10 : 12;
                    return `<text x="${x}" y="${height - 14}" text-anchor="middle" font-size="${size}" font-weight="600" fill="#94a3b8">${item.label}</text>`;
                }).join('');

                const chartMarkup = series.map((item, index) => {
                    const barWidth = Math.max(step - (activeMode === 'bulanan' ? 6 : 18), activeMode === 'bulanan' ? 8 : 18);
                    const x = padding.left + (step * index) + ((step - barWidth) / 2);
                    const y = getY(item.total);
                    const barHeight = (height - padding.bottom) - y;
                    return `<g data-chart-hover="${index}" class="cursor-pointer"><rect x="${x}" y="${y}" width="${barWidth}" height="${Math.max(barHeight, 4)}" rx="${activeMode === 'bulanan' ? 6 : 10}" fill="#E8711A" /><title>${item.full_label}: ${formatRupiah(item.total)}</title></g>`;
                }).join('');

                svg.innerHTML = `${gridLines}${chartMarkup}${labels}`;

                svg.querySelectorAll('[data-chart-hover]').forEach((node) => {
                    const index = Number(node.getAttribute('data-chart-hover'));
                    const item = series[index];

                    node.addEventListener('mousemove', (event) => showTooltip(event, item));
                    node.addEventListener('mouseenter', (event) => showTooltip(event, item));
                    node.addEventListener('mouseleave', () => {
                        tooltip.classList.add('hidden');
                    });
                });
            };

            modeSelect.addEventListener('change', () => {
                activeMode = modeSelect.value || 'tahunan';
                render();
            });

            periodSelect.addEventListener('change', () => {
                if (activeMode === 'bulanan') {
                    activeMonth = Number(periodSelect.value || 1);
                } else {
                    activeYear = Number(periodSelect.value || activeYear);
                }
                render();
            });

            render();
        })();
    </script>
@endsection
