@extends('layouts.app')

@php
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
    $canManagePenarikan = auth()->user()->hasPermission('barang_keluar.manage');
    $canReviewPenarikan = auth()->user()->hasPermission('barang_keluar.review');
    $showPenarikanDetail = filled($detailTransaksi ?? null);
    $hasPenarikanFormErrors = (! $showPenarikanDetail) && (
        request()->boolean('open_form')
        || $errors->has('tanggal_penarikan')
        || $errors->has('ulasan')
        || $errors->has('ruangan_id')
        || $errors->has('items')
        || $errors->has('global')
        || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'items.'))
    );
@endphp

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Riwayat Barang Keluar</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('barang-keluar.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('barang-keluar.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if ($canManagePenarikan)
                    @if ($showPenarikanDetail)
                        <a href="{{ route('barang-keluar', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">{{ $isManager ? 'Tambah Barang Keluar' : 'Ajukan Barang Keluar' }}</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#penarikan-form-inline" data-toggle-open-text="Tutup Form Barang Keluar" data-toggle-closed-text="{{ $isManager ? 'Tambah Barang Keluar' : 'Ajukan Barang Keluar' }}" aria-expanded="{{ $hasPenarikanFormErrors ? 'true' : 'false' }}" aria-controls="penarikan-form-inline">{{ $isManager ? 'Tambah Barang Keluar' : 'Ajukan Barang Keluar' }}</button>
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

        @if ($canManagePenarikan && ! $showPenarikanDetail)
            <div id="penarikan-form-inline" class="mt-6 {{ $hasPenarikanFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.penarikan-form', [
                    'isInline' => true,
                    'showCancelLink' => false,
                    'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                ])
            </div>
        @endif

        @if ($detailTransaksi)
            <div class="mt-6" id="barang-keluar-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('barang-keluar', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.penarikan-detail-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('barang-keluar') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#barang-keluar-table-area">
            <div class="grid gap-6">
                @if ($isManager)
                    <div class="grid gap-6 md:grid-cols-2">
                        <label class="flex flex-col gap-2">
                            <span class="filter-field__label">Cari Barang</span>
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="barang-keluar-search" type="text" name="cari" value="{{ request('cari') }}" list="daftar-rekomendasi-barang-keluar" class="filter-search__input pr-4" placeholder="Cari barang...">
                            </div>
                        </label>

                        <label class="flex flex-col gap-2">
                            <span class="filter-field__label whitespace-nowrap">Nama Guru</span>
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="barang-keluar-guru-search" type="text" name="guru" value="{{ request('guru') }}" list="daftar-guru-barang-keluar" class="filter-search__input pr-4" placeholder="Ketik username guru...">
                            </div>
                        </label>
                    </div>

                    <datalist id="daftar-guru-barang-keluar">
                        @foreach ($guruList as $guru)
                            <option value="{{ $guru->username }}"></option>
                        @endforeach
                    </datalist>

                    <datalist id="daftar-reviewer-barang-keluar">
                        @foreach ($reviewerList as $reviewer)
                            <option value="{{ $reviewer->username }}"></option>
                        @endforeach
                    </datalist>
                @else
                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-keluar-search" type="text" name="cari" value="{{ request('cari') }}" list="daftar-rekomendasi-barang-keluar" class="filter-search__input pr-4" placeholder="Cari barang...">
                        </div>
                    </label>
                @endif

                <datalist id="daftar-rekomendasi-barang-keluar">
                    @foreach ($daftarBarang as $namaBarang)
                        <option value="{{ $namaBarang }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-kategori-barang-keluar">
                    @foreach ($daftarKategori as $kategori)
                        <option value="{{ $kategori }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-ruangan-barang-keluar">
                    @foreach (($daftarRuangan ?? collect()) as $ruangan)
                        <option value="{{ $ruangan }}"></option>
                    @endforeach
                </datalist>

                <div class="grid gap-6 md:grid-cols-2 {{ $isManager ? 'xl:grid-cols-4' : '' }}">
                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label whitespace-nowrap">Kategori</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-keluar-kategori-search" type="text" name="kategori" value="{{ request('kategori') }}" list="daftar-kategori-barang-keluar" class="filter-search__input pr-4" placeholder="Cari kategori...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label whitespace-nowrap">Filter Ulasan</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-keluar-ulasan-search" type="text" name="ulasan" value="{{ request('ulasan') }}" class="filter-search__input pr-4" placeholder="Ketik ulasan barang keluar...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-2">
                        <span class="filter-field__label whitespace-nowrap">Ruangan</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="barang-keluar-ruangan-search" type="text" name="ruangan" value="{{ request('ruangan') }}" list="daftar-ruangan-barang-keluar" class="filter-search__input pr-4" placeholder="Cari ruangan...">
                        </div>
                    </label>

                    @if ($isManager)
                        <label class="flex flex-col gap-2">
                            <span class="filter-field__label whitespace-nowrap">Ditinjau Oleh</span>
                            <div class="filter-search">
                                <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="M20 20l-3.5-3.5"></path>
                                </svg>
                                <input id="barang-keluar-reviewer-search" type="text" name="ditinjau" value="{{ request('ditinjau') }}" list="daftar-reviewer-barang-keluar" class="filter-search__input pr-4" placeholder="Ketik username peninjau...">
                            </div>
                        </label>
                    @endif
                </div>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label whitespace-nowrap">Status</span>
                    <div class="grid gap-4 md:grid-cols-3 w-full text-sm text-slate-700">
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="status[]" value="pending" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($statusDipilih ?? collect())->contains('pending') ? 'checked' : '' }}>
                            <span>Pending</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="status[]" value="approved" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($statusDipilih ?? collect())->contains('approved') ? 'checked' : '' }}>
                            <span>Disetujui</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="status[]" value="rejected" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($statusDipilih ?? collect())->contains('rejected') ? 'checked' : '' }}>
                            <span>Ditolak</span>
                        </label>
                    </div>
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
                            <a href="{{ route('barang-keluar') }}" class="brand-btn-reset whitespace-nowrap">Reset</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div id="barang-keluar-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Status</th>
                            @if ($isManager)
                                <th class="px-4 py-3">Pengaju</th>
                            @endif
                            <th class="px-4 py-3">Ditinjau Oleh</th>
                            <th class="px-4 py-3">Ruangan</th>
                            <th class="px-4 py-3">Ulasan</th>
                            <th class="px-4 py-3">Jumlah Barang</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayat as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ optional($item->tanggal_penarikan)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3"><span class="status-badge status-badge--{{ $item->status ?? 'approved' }}">{{ match($item->status) { 'pending' => 'Pending', 'rejected' => 'Ditolak', default => 'Disetujui' } }}</span></td>
                                @if ($isManager)
                                    <td class="px-4 py-3">{{ $item->requester?->username ?? '-' }}</td>
                                @endif
                                <td class="px-4 py-3">{{ $item->reviewer?->username ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->ruangan?->nama_ruangan ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->ulasan }}</td>
                                <td class="px-4 py-3">{{ $item->detail_count }} barang</td>
                                <td class="px-4 py-3">
                                    <div class="table-actions">
                                        <a href="{{ ($detailId ?? 0) === $item->id ? route('barang-keluar', request()->except(['detail', 'open_form'])) : route('barang-keluar', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : ($canReviewPenarikan && $item->status === 'pending' ? 'Review' : 'Detail') }}</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isManager ? '9' : '8' }}" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat barang keluar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
