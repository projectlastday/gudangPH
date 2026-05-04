@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Riwayat Barang Masuk</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('barang-masuk.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('barang-masuk.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @php($showBarangMasukDetail = filled($detailTransaksi ?? null))
                @php($hasBarangMasukFormErrors = (! $showBarangMasukDetail) && (request()->boolean('open_form') || request()->filled('barang_nama') || $errors->has('tanggal_masuk') || $errors->has('sumber_toko') || $errors->has('dana_keluar') || $errors->has('catatan') || $errors->has('gambar') || $errors->has('gambar.*') || $errors->has('items') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'items.'))))
                @if (auth()->user()->hasPermission('barang_masuk.manage'))
                    @if ($showBarangMasukDetail)
                        <a href="{{ route('barang-masuk', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">Tambah Barang Masuk</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#barang-masuk-form-inline" data-toggle-open-text="Tutup Form Barang Masuk" data-toggle-closed-text="Tambah Barang Masuk" aria-expanded="{{ $hasBarangMasukFormErrors ? 'true' : 'false' }}" aria-controls="barang-masuk-form-inline">Tambah Barang Masuk</button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('global'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first('global') }}
            </div>
        @endif

        @if (auth()->user()->hasPermission('barang_masuk.manage') && ! $showBarangMasukDetail)
            <div id="barang-masuk-form-inline" class="mt-6 {{ $hasBarangMasukFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.barang-masuk-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                ])
            </div>
        @endif

        @if ($detailTransaksi && auth()->user()->hasPermission('barang_masuk.manage'))
            <div class="mt-6" id="barang-masuk-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('barang-masuk', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.barang-masuk-edit-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('barang-masuk') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#barang-masuk-table-area">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-3">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Sumber</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-masuk-sumber-search" type="text" name="sumber_toko" value="{{ request('sumber_toko') }}" list="daftar-rekomendasi-sumber-barang-masuk" class="filter-search__input pr-4" placeholder="Cari sumber...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Kategori</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-masuk-kategori-search" type="text" name="kategori" value="{{ request('kategori') }}" list="daftar-kategori-barang-masuk" class="filter-search__input pr-4" placeholder="Cari kategori...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Status</span>
                        <select name="status" class="brand-input w-full bg-white">
                            <option value="">Semua status</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                            <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-sumber-barang-masuk">
                    @foreach ($daftarSumber as $sumber)
                        <option value="{{ $sumber }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-kategori-barang-masuk">
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori }}"></option>
                    @endforeach
                </datalist>

                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Dana Min</span>
                        <input type="number" name="dana_min" value="{{ request('dana_min') }}" class="brand-input w-full bg-white" min="0" step="1" inputmode="numeric">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Dana Max</span>
                        <input type="number" name="dana_max" value="{{ request('dana_max') }}" class="brand-input w-full bg-white" min="0" step="1" inputmode="numeric">
                    </label>
                </div>

                <div class="w-full border-t border-gray-200 pt-4" style="display:flex; gap:1rem; align-items:flex-end;">
                    <label class="flex flex-col gap-[6px]" style="flex:1;">
                        <span class="filter-field__label">Mulai</span>
                        <input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white">
                    </label>

                    <label class="flex flex-col gap-[6px]" style="flex:1;">
                        <span class="filter-field__label">Selesai</span>
                        <input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white">
                    </label>

                    <div class="flex items-end" style="margin-left:auto;">
                        <div class="flex items-center gap-2 whitespace-nowrap">
                            <a href="{{ route('barang-masuk') }}" class="brand-btn-reset whitespace-nowrap">Reset</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div id="barang-masuk-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Sumber</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Dana</th>
                            @if (auth()->user()->hasPermission('barang_masuk.manage'))
                                <th class="px-4 py-3">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayat as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->tanggal_masuk)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->sumber_toko }}</td>
                                <td class="px-4 py-3"><span class="status-badge status-badge--{{ $item->status === 'approved' ? 'approved' : ($item->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $item->status === 'approved' ? 'Disetujui' : ($item->status === 'rejected' ? 'Ditolak' : 'Pending') }}</span></td>
                                <td class="px-4 py-3">{{ is_null($item->dana_keluar) ? '-' : 'Rp ' . number_format($item->dana_keluar, 0, ',', '.') }}</td>
                                @if (auth()->user()->hasPermission('barang_masuk.manage'))
                                    <td class="px-4 py-3">
                                        <div class="table-actions">
                                            <a href="{{ ($detailId ?? 0) === $item->id ? route('barang-masuk', request()->except(['detail', 'open_form'])) : route('barang-masuk', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : 'Detail' }}</a>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->hasPermission('barang_masuk.manage') ? 6 : 5 }}" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat barang masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </section>
@endsection
