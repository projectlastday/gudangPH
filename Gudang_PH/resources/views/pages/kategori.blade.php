@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Manajemen Kategori</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('kategori.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('kategori.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @php($showKategoriDetail = filled($detailKategori ?? null))
                @php($hasKategoriFormErrors = (! $showKategoriDetail) && (request()->boolean('open_form') || $errors->has('nama_kategori') || $errors->has('tanggal')))
                @if (auth()->user()->hasPermission('kategori.manage'))
                    @if ($showKategoriDetail)
                        <a href="{{ route('kategori', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">Tambah Kategori</a>
                    @else
                        <button type="button" class="brand-btn-primary" id="toggle-kategori-form" data-toggle-target="#kategori-form-inline" data-toggle-open-text="Tutup Form Kategori" data-toggle-closed-text="Tambah Kategori" aria-expanded="{{ $hasKategoriFormErrors ? 'true' : 'false' }}" aria-controls="kategori-form-inline">Tambah Kategori</button>
                    @endif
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

        @if (auth()->user()->hasPermission('kategori.manage') && ! $showKategoriDetail)
            <div id="kategori-form-inline" class="mt-6 {{ $hasKategoriFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.kategori-form', [
                    'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                    'isInline' => true,
                ])
            </div>
        @endif

        @if ($detailKategori && auth()->user()->hasPermission('kategori.manage'))
            <div class="mt-6" id="kategori-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('kategori', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.kategori-detail-content', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('kategori') }}" class="mt-6 filter-panel" data-auto-filter-target="#kategori-table-area">
            <div class="grid gap-4">
                <div class="grid gap-4 xl:grid-cols-12">
                    <label class="flex flex-col gap-[6px] xl:col-span-12">
                        <span class="filter-field__label">Cari kategori</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="kategori-search-input" type="text" name="cari" value="{{ request('cari') }}" class="filter-search__input pr-4" placeholder="Cari kategori...">
                        </div>

                    </label>
                </div>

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
                            <span class="filter-field__label">Urutkan Berdasarkan</span>
                            <select name="sort" class="brand-input min-w-[190px] bg-white">
                                <option value="terbaru" {{ request('sort', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Terbaru</option>
                                <option value="jumlah_barang" {{ request('sort') === 'jumlah_barang' ? 'selected' : '' }}>Jumlah Barang</option>
                                <option value="nama_kategori" {{ request('sort') === 'nama_kategori' ? 'selected' : '' }}>Nama Kategori</option>
                            </select>
                        </div>
                        <div class="grid gap-1">
                            <span class="filter-field__label"> </span>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" name="arah" value="asc" class="table-action table-action--neutral">↑ Naik</button>
                                <button type="submit" name="arah" value="desc" class="table-action table-action--neutral">↓ Turun</button>
                            </div>
                        </div>
                    </div>
                    <div class="filter-toolbar__actions">
                        <a href="{{ route('kategori') }}" class="brand-btn-reset">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div id="kategori-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Nama Kategori</th>
                        <th class="px-4 py-3">Jumlah Barang</th>
                        @if (auth()->user()->hasPermission('kategori.manage'))
                            <th class="px-4 py-3">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_kategori }}</td>
                            <td class="px-4 py-3">{{ $item->barang_aktif_count }}</td>
                            @if (auth()->user()->hasPermission('kategori.manage'))
                                <td class="px-4 py-3">
                                    <div class="table-actions">
                                        <a href="{{ ($detailId ?? 0) === $item->id ? route('kategori', request()->except(['detail', 'open_form'])) : route('kategori', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : 'Detail' }}</a>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isManager() ? 5 : 4 }}" class="px-4 py-6 text-center text-slate-500">Belum ada kategori aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
                </table>
            </div>
        </div>

    </section>
@endsection


