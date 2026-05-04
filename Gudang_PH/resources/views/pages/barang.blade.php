@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Data Barang</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('barang.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('barang.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @php($hasBarangFormErrors = request()->boolean('open_form') || request()->filled('kategori_nama') || $errors->has('kategori_nama') || $errors->has('nama_barang') || $errors->has('tanggal'))
                @if (auth()->user()->hasPermission('barang.manage'))
                    <button type="button" class="brand-btn-primary" data-toggle-target="#barang-form-inline" data-toggle-open-text="Tutup Form Barang" data-toggle-closed-text="Tambah Barang" aria-expanded="{{ $hasBarangFormErrors ? 'true' : 'false' }}" aria-controls="barang-form-inline">Tambah Barang</button>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if (auth()->user()->hasPermission('barang.manage'))
            <div id="barang-form-inline" class="mt-6 {{ $hasBarangFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.barang-form', [
                    'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                    'isInline' => true,
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('barang') }}" class="mt-6 filter-panel" data-auto-filter-target="#barang-table-area">
            <div class="grid gap-4">
                <div class="grid gap-4 md:grid-cols-12">
                    <label class="flex flex-col gap-[6px] md:col-span-8">
                        <span class="filter-field__label">Cari barang</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-search-input" type="text" name="cari" value="{{ request('cari') }}" list="daftar-rekomendasi-barang" class="filter-search__input pr-4" placeholder="Cari barang...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px] md:col-span-4">
                        <span class="filter-field__label">Cari Kategori</span>
                        <div class="filter-search">
                            <input id="barang-kategori-input" type="text" name="kategori" value="{{ request('kategori') }}" list="daftar-rekomendasi-kategori" class="brand-input w-full" placeholder="Cari kategori...">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-barang">
                    @foreach ($daftarBarang as $namaBarang)
                        <option value="{{ $namaBarang }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-kategori">
                    @foreach ($daftarKategori as $namaKategori)
                        <option value="{{ $namaKategori }}"></option>
                    @endforeach
                </datalist>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-12">
                    <label class="flex flex-col gap-[6px] xl:col-span-6">
                        <span class="filter-field__label">Stok Min</span>
                        <input type="number" name="stok_min" value="{{ request('stok_min') }}" class="filter-number" min="0" step="1" inputmode="numeric">
                    </label>

                    <label class="flex flex-col gap-[6px] xl:col-span-6">
                        <span class="filter-field__label">Stok Max</span>
                        <input type="number" name="stok_max" value="{{ request('stok_max') }}" class="filter-number" min="0" step="1" inputmode="numeric">
                    </label>
                </div>

                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-12">
                    <label class="flex flex-col gap-[6px] xl:col-span-6">
                        <span class="filter-field__label">Mulai</span>
                        <input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white">
                    </label>

                    <label class="flex flex-col gap-[6px] xl:col-span-6">
                        <span class="filter-field__label">Selesai</span>
                        <input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white">
                    </label>
                </div>

                <div class="filter-toolbar__footer">
                    <div class="filter-toolbar__sort">
                        <div class="grid gap-1">
                            <span class="filter-field__label">Urutkan Stok</span>
                            <select name="stok_jenis" class="brand-input min-w-[190px] bg-white">
                                <option value="semua" {{ request('stok_jenis', 'semua') === 'semua' ? 'selected' : '' }}>Semua</option>
                                <option value="stok_baik" {{ request('stok_jenis') === 'stok_baik' ? 'selected' : '' }}>Stok Baik</option>
                                <option value="stok_kurang_baik" {{ request('stok_jenis') === 'stok_kurang_baik' ? 'selected' : '' }}>Stok Kurang Baik</option>
                                <option value="stok_rusak" {{ request('stok_jenis') === 'stok_rusak' ? 'selected' : '' }}>Stok Rusak</option>
                            </select>
                        </div>
                        <div class="grid gap-1">
                            <span class="filter-field__label">&nbsp</span>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="arah" value="asc" class="table-action table-action--neutral">↑ Naik</button>
                                <button type="submit" name="arah" value="desc" class="table-action table-action--neutral">↓ Turun</button>
                            </div>
                        </div>
                    </div>
                    <div class="filter-toolbar__actions">
                        <a href="{{ route('barang') }}" class="brand-btn-reset">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="barang-table-area" class="mt-6">
            <div class="brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Barang</th>
                        <th class="px-4 py-3">Baik</th>
                        <th class="px-4 py-3">Kurang Baik</th>
                        <th class="px-4 py-3">Rusak</th>
                        @if (auth()->user()->hasPermission('barang.manage'))
                            <th class="px-4 py-3">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $item->kategori?->nama_kategori ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_barang }}</td>
                            <td class="px-4 py-3">{{ $item->stok_baik }}</td>
                            <td class="px-4 py-3">{{ $item->stok_kurang_baik }}</td>
                            <td class="px-4 py-3">{{ $item->stok_rusak }}</td>
                            @if (auth()->user()->hasPermission('barang.manage'))
                                <td class="px-4 py-3">
                                    <div class="table-actions">
                                        <a href="{{ route('barang.edit', $item->id) }}" class="table-action table-action--neutral">Edit</a>
                                        <form action="{{ route('barang.hapus', $item->id) }}" method="POST" onsubmit="return confirm('Hapus barang ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action table-action--danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isManager() ? 8 : 7 }}" class="px-4 py-6 text-center text-slate-500">Belum ada barang aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </section>
@endsection
