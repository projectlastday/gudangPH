@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
@endphp

<section class="{{ $wrapperClass }}">
        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
            <div class="space-y-3">
                <span class="inline-flex items-center rounded-full bg-orange-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#e87722]">Kategori</span>
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $kategori->nama_kategori }}</h2>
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
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Jumlah Barang</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $barangList->count() }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Barang Masuk</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $riwayatBarangMasuk->count() }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Barang Keluar</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $riwayatBarangKeluar->count() }}</p>
                </div>
            </div>

            <form action="{{ route('kategori.update', $kategori->id) }}" method="POST" class="mt-6 grid gap-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="{{ $isInline ? 'inline' : 'detail' }}">

                <div class="grid gap-2">
                    <label for="nama_kategori" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Kategori</label>
                    <input id="nama_kategori" name="nama_kategori" type="text" class="brand-input w-full bg-slate-50" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" placeholder="Contoh: ATK">
                </div>

                <div class="grid gap-2">
                    <label for="tanggal" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                    <input id="tanggal" name="tanggal" type="text" class="brand-input w-full bg-slate-50" value="{{ old('tanggal', optional($kategori->created_at)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                </div>

                <div class="flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                    <button type="submit" class="brand-btn-primary">Update Kategori</button>
                </div>
            </form>

            <form action="{{ route('kategori.hapus', $kategori->id) }}" method="POST" class="mt-2" onsubmit="return confirm('Hapus kategori ini?');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="redirect_to" value="{{ $isInline ? 'inline' : 'detail' }}">
                <button type="submit" class="brand-btn-danger">Hapus Kategori</button>
            </form>
        </div>

        <div class="grid gap-6 xl:col-span-2">
            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Barang dalam Kategori Ini</h3>
                        <p class="mt-1 text-sm text-slate-500">Daftar barang aktif yang terdaftar.</p>
                    </div>
                    <div class="flex gap-2">
                        @if (auth()->user()->hasPermission('export.docx'))
                            <a href="{{ route('kategori.detail.barang.export.docx', $kategori->id) }}" class="table-action table-action--neutral" title="Export DOCX">DOCX</a>
                        @endif
                        @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                            <a href="{{ route('kategori.detail.barang.export.pdf', $kategori->id) }}" class="table-action table-action--neutral" title="Export PDF">PDF</a>
                        @endif
                        @if (auth()->user()->hasPermission('barang.view'))
                            <a href="{{ route('barang', ['kategori' => $kategori->nama_kategori]) }}" class="table-action table-action--neutral whitespace-nowrap">Buka Halaman</a>
                        @endif
                    </div>
                </div>

                <div class="mt-5 brand-table-wrap">
                    <table class="brand-table">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-4 py-3">Nama Barang</th>
                                <th class="px-4 py-3">Stok Baik</th>
                                <th class="px-4 py-3">Kurang Baik</th>
                                <th class="px-4 py-3">Rusak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($barangList as $barang)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $barang->nama_barang }}</td>
                                    <td class="px-4 py-3">{{ $barang->stok_baik }}</td>
                                    <td class="px-4 py-3">{{ $barang->stok_kurang_baik }}</td>
                                    <td class="px-4 py-3">{{ $barang->stok_rusak }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada barang pada kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Barang Masuk Terkait</h3>
                    </div>
                    @if (auth()->user()->hasPermission('barang_masuk.view'))
                        <a href="{{ route('barang-masuk', ['kategori' => $kategori->nama_kategori]) }}" class="table-action table-action--neutral whitespace-nowrap">Buka Halaman</a>
                    @endif
                </div>

                <div class="mt-5 brand-table-wrap">
                    <table class="brand-table">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Sumber</th>
                                <th class="px-4 py-3">Barang</th>
                                <th class="px-4 py-3">Total Qty</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($riwayatBarangMasuk as $item)
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $item['tanggal'] ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $item['sumber'] ?: '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['barang'] ?: '-' }}</td>
                                    <td class="px-4 py-3">{{ $item['total_qty'] }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('barang-masuk.edit', $item['id']) }}" class="table-action table-action--neutral">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada barang masuk terkait kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Barang Keluar Terkait</h3>
                    </div>
                    @if (auth()->user()->hasPermission('barang_keluar.view'))
                        <a href="{{ route('barang-keluar', ['kategori' => $kategori->nama_kategori]) }}" class="table-action table-action--neutral whitespace-nowrap">Buka Halaman</a>
                    @endif
                </div>

                <div class="mt-5 brand-table-wrap">
                    <table class="brand-table">
                        <thead class="brand-thead">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Barang</th>
                                <th class="px-4 py-3">Total Qty</th>
                                <th class="px-4 py-3">Ulasan</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($riwayatBarangKeluar as $item)
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $item['tanggal'] ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="status-badge status-badge--{{ $item['status'] }}">{{ ucfirst($item['status']) }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['barang'] ?: '-' }}</td>
                                    <td class="px-4 py-3">{{ $item['total_qty'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item['ulasan'] ?: '-' }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('barang-keluar.edit', $item['id']) }}" class="table-action table-action--neutral">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada barang keluar terkait kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
