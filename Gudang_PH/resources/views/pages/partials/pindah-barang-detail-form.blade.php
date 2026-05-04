@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
    $canReview = auth()->user()->hasPermission('pindah_barang.review');
    $statusLabel = match ($transaksi->status) {
        'pending' => 'Pending',
        'rejected' => 'Ditolak',
        default => 'Disetujui',
    };
@endphp

<section class="{{ $wrapperClass }}">
    <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#e87722]">
                    Pindah Barang
                </div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Detail Pindah Barang</h2>
            </div>
            <span class="status-badge status-badge--{{ $transaksi->status }}">{{ $statusLabel }}</span>
        </div>

        <div class="mt-6 grid gap-4">
            <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                <div class="grid gap-3 text-sm text-slate-600">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Pengaju</p>
                        <p class="mt-1 font-medium text-slate-900">{{ $transaksi->pembuat?->username ?? '-' }}</p>
                    </div>
                    @if ($transaksi->reviewer)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Ditinjau Oleh</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $transaksi->reviewer->username }}</p>
                        </div>
                    @endif
                    @if ($transaksi->reviewed_at)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Waktu Tinjau</p>
                            <p class="mt-1 font-medium text-slate-900">{{ $transaksi->reviewed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                        </div>
                    @endif
                    @if ($transaksi->rejection_reason)
                        <div class="border-l-4 border-red-300 pl-3">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-500">Alasan Penolakan</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $transaksi->rejection_reason }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                <input type="text" class="brand-input w-full bg-slate-50" value="{{ optional($transaksi->tanggal_mutasi)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}" readonly>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Asal</label>
                <input type="text" class="brand-input w-full bg-slate-50" value="{{ $transaksi->asal?->nama_ruangan ?? '-' }}" readonly>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Tujuan</label>
                <input type="text" class="brand-input w-full bg-slate-50" value="{{ $transaksi->tujuan?->nama_ruangan ?? '-' }}" readonly>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan</label>
                <textarea class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700" readonly>{{ $transaksi->catatan }}</textarea>
            </div>
        </div>

        @if ($canReview && $transaksi->isPending())
            <div class="mt-6 border-t border-gray-100 pt-4">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tinjau Permintaan</p>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('pindah-barang.setujui', $transaksi->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="brand-btn-primary">Setujui</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('pindah-barang.tolak', $transaksi->id) }}" class="mt-4 grid gap-3">
                    @csrf
                    @method('PATCH')
                    <label class="grid gap-2">
                        <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Alasan Penolakan</span>
                        <textarea name="rejection_reason" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis alasan penolakan..." required></textarea>
                    </label>
                    <button type="submit" class="brand-btn-danger justify-self-start">Tolak</button>
                </form>
            </div>
        @endif
    </div>

    <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Daftar Barang</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('pindah-barang.detail.export.docx', $transaksi->id) }}" class="table-action table-action--neutral" title="Export DOCX">DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('pindah-barang.detail.export.pdf', $transaksi->id) }}" class="table-action table-action--neutral" title="Export PDF">PDF</a>
                @endif
            </div>
        </div>

        <div class="mt-6 space-y-4">
            @foreach ($transaksi->detail as $item)
                <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-5">
                    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px] lg:items-end">
                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label">Barang</span>
                            <input type="text" class="brand-input w-full bg-white" value="{{ $item->barang?->nama_barang ?? '-' }}" readonly>
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Baik</span>
                            <input type="number" class="brand-input w-full bg-white" value="{{ $item->qty_baik }}" readonly>
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Kurang Baik</span>
                            <input type="number" class="brand-input w-full bg-white" value="{{ $item->qty_kurang_baik }}" readonly>
                        </label>

                        <label class="flex flex-col gap-[6px]">
                            <span class="filter-field__label whitespace-nowrap">Rusak</span>
                            <input type="number" class="brand-input w-full bg-white" value="{{ $item->qty_rusak }}" readonly>
                        </label>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 flex items-center justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3 text-sm">
            <div class="font-semibold text-slate-900">Total item: <span>{{ count($transaksi->detail) }}</span></div>
        </div>
    </div>
</section>
