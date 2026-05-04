@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
@endphp

<section class="{{ $wrapperClass }}">
    <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
        <div class="space-y-3">
            <span class="inline-flex items-center rounded-full bg-orange-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#e87722]">Ruangan</span>
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $ruangan->nama_ruangan }}</h2>
                <p class="mt-1 text-sm leading-6 text-slate-500">Kelola wali / PIC ruangan, lihat stok ruangan, dan pantau mutasi.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first() }}</div>
        @endif

        <div class="mt-6 grid gap-3 sm:grid-cols-3 xl:grid-cols-1">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tipe</p>
                <p class="mt-2 text-sm font-semibold text-slate-900">{{ $ruangan->tipeLabel() }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Wali / PIC</p>
                <p class="mt-2 text-sm font-semibold text-slate-900">{{ $ruangan->pic?->username ?? '-' }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Jumlah Barang</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $barangList->count() }}</p>
            </div>
        </div>

        <form action="{{ route('ruangan.update', $ruangan->id) }}" method="POST" class="mt-6 grid gap-4">
            @csrf
            @method('PUT')
            <label class="grid gap-2">
                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Ruangan</span>
                <input type="text" name="nama_ruangan" value="{{ old('nama_ruangan', $ruangan->nama_ruangan) }}" class="brand-input w-full bg-slate-50">
            </label>
            <label class="grid gap-2">
                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tipe</span>
                <select name="tipe_ruangan" class="brand-input w-full bg-slate-50">
                    @foreach ($tipeOptions as $value => $label)
                        <option value="{{ $value }}" {{ old('tipe_ruangan', $ruangan->tipe_ruangan) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2">
                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Wali / PIC</span>
                <select name="pic_user_id" class="brand-input w-full bg-slate-50">
                    <option value="">Belum dipilih</option>
                    @foreach ($picList as $pic)
                        <option value="{{ $pic->id }}" {{ (string) old('pic_user_id', $ruangan->pic_user_id) === (string) $pic->id ? 'selected' : '' }}>{{ $pic->username }} — {{ $pic->roleLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2">
                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</span>
                <input type="text" name="tanggal" value="{{ old('tanggal', optional($ruangan->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" class="brand-input w-full bg-slate-50">
            </label>
            <div class="lg:col-span-2 flex justify-start">
                <a href="{{ route('admin.akun.index', ['open_form' => 1]) }}" class="table-action table-action--neutral">Tambah Akun</a>
            </div>
            <div class="flex flex-wrap gap-2 border-t border-gray-100 pt-4 lg:col-span-2">
                <button type="submit" class="brand-btn-primary">Update Ruangan</button>
            </div>
        </form>

        <div class="mt-2 flex flex-wrap gap-2">
            <form action="{{ route('ruangan.hapus', $ruangan->id) }}" method="POST" onsubmit="return confirm('Hapus ruangan ini dan kembalikan stok ke gudang?');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="restore_stock" value="1">
                <button type="submit" class="brand-btn-danger">Hapus + Kembalikan Stok</button>
            </form>
            <form action="{{ route('ruangan.hapus', $ruangan->id) }}" method="POST" onsubmit="return confirm('Hapus ruangan ini tanpa mengembalikan stok?');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="restore_stock" value="0">
                <button type="submit" class="brand-btn-secondary">Hapus Tanpa Kembalikan Stok</button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 xl:col-span-2">
        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Barang di Ruangan Ini</h3>
                    <p class="mt-1 text-sm text-slate-500">Stok ruangan aktif per barang.</p>
                </div>
                <div class="flex gap-2">
                    @if (auth()->user()->hasPermission('export.docx'))
                        <a href="{{ route('ruangan.detail.stok.export.docx', $ruangan->id) }}" class="table-action table-action--neutral" title="Export DOCX">DOCX</a>
                    @endif
                    @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                        <a href="{{ route('ruangan.detail.stok.export.pdf', $ruangan->id) }}" class="table-action table-action--neutral" title="Export PDF">PDF</a>
                    @endif
                </div>
            </div>
            <div class="mt-5 brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Baik</th>
                            <th class="px-4 py-3">Kurang Baik</th>
                            <th class="px-4 py-3">Rusak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($barangList as $stok)
                            <tr>
                                <td class="px-4 py-3">{{ $stok->barang?->kategori?->nama_kategori ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $stok->barang?->nama_barang ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $stok->stok_baik }}</td>
                                <td class="px-4 py-3">{{ $stok->stok_kurang_baik }}</td>
                                <td class="px-4 py-3">{{ $stok->stok_rusak }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada barang di ruangan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Riwayat Barang Keluar ke Ruangan</h3>
            </div>
            <div class="mt-5 brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Pengaju</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Ulasan</th><th class="px-4 py-3">Jumlah Barang</th></tr></thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayatKeluar as $item)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap">{{ optional($item->tanggal_penarikan)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">{{ $item->requester?->username ?? '-' }}</td>
                                <td class="px-4 py-3">{{ ucfirst($item->status) }}</td>
                                <td class="px-4 py-3">{{ $item->ulasan }}</td>
                                <td class="px-4 py-3">{{ $item->detail->count() }} barang</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat barang keluar untuk ruangan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Riwayat Pindah Barang</h3>
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 p-4">
                    <h4 class="font-semibold text-slate-900">Mutasi Masuk</h4>
                    <div class="mt-3 space-y-3 text-sm">
                        @forelse ($riwayatMutasiMasuk as $mutasi)
                            <div class="rounded-xl bg-slate-50 px-3 py-3">
                                <p class="font-medium text-slate-900">{{ $mutasi->asal?->nama_ruangan ?? '-' }} → {{ $mutasi->tujuan?->nama_ruangan ?? '-' }}</p>
                                <p class="text-slate-500">{{ optional($mutasi->tanggal_mutasi)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                            </div>
                        @empty
                            <p class="text-slate-500">Belum ada mutasi masuk.</p>
                        @endforelse
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 p-4">
                    <h4 class="font-semibold text-slate-900">Mutasi Keluar</h4>
                    <div class="mt-3 space-y-3 text-sm">
                        @forelse ($riwayatMutasiKeluar as $mutasi)
                            <div class="rounded-xl bg-slate-50 px-3 py-3">
                                <p class="font-medium text-slate-900">{{ $mutasi->asal?->nama_ruangan ?? '-' }} → {{ $mutasi->tujuan?->nama_ruangan ?? '-' }}</p>
                                <p class="text-slate-500">{{ optional($mutasi->tanggal_mutasi)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                            </div>
                        @empty
                            <p class="text-slate-500">Belum ada mutasi keluar.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
                </div>
                </div>
            </div>
        </div>
    </div>
</section>
