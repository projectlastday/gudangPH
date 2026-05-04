@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Riwayat Stok Opname</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('stok-opname.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('stok-opname.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if (auth()->user()->hasPermission('stok_opname.manage'))
                    <button type="button" class="brand-btn-primary" data-toggle-target="#stok-opname-form-inline" data-toggle-open-text="Tutup Form Stok Opname" data-toggle-closed-text="Tambah Stok Opname" aria-expanded="{{ $showInlineForm ? 'true' : 'false' }}" aria-controls="stok-opname-form-inline">Tambah Stok Opname</button>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        @if (auth()->user()->hasPermission('stok_opname.manage'))
            <div id="stok-opname-form-inline" class="mt-6 {{ $showInlineForm ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.stok-opname-form', [
                    'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                    'isInline' => true,
                    'previewRouteName' => 'stok-opname',
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('stok-opname') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#stok-opname-table-area">
            <div class="grid gap-6">
                <label class="flex flex-col gap-2">
                    <span class="filter-field__label">Cari Barang</span>
                    <div class="filter-search">
                        <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="M20 20l-3.5-3.5"></path>
                        </svg>
                        <input id="stok-opname-search" type="text" name="cari" value="{{ request('cari') }}" list="daftar-rekomendasi-barang-stok-opname" class="filter-search__input pr-4" placeholder="Cari nama barang...">
                    </div>
                </label>

                <div class="grid gap-6 lg:grid-cols-2">
                    <label class="flex flex-col gap-3">
                        <span class="filter-field__label">Kondisi Dari</span>
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-col gap-4 text-sm text-slate-700">
                                @foreach ($daftarKondisi as $value => $label)
                                    <label class="inline-flex items-center gap-3 leading-6">
                                        <input type="checkbox" name="kondisi_dari[]" value="{{ $value }}" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ $kondisiDariDipilih->contains($value) ? 'checked' : '' }}>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </label>

                    <label class="flex flex-col gap-3">
                        <span class="filter-field__label">Kondisi Ke</span>
                        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-col gap-4 text-sm text-slate-700">
                                @foreach ($daftarKondisi as $value => $label)
                                    <label class="inline-flex items-center gap-3 leading-6">
                                        <input type="checkbox" name="kondisi_ke[]" value="{{ $value }}" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ $kondisiKeDipilih->contains($value) ? 'checked' : '' }}>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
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
                            <a href="{{ route('stok-opname') }}" class="brand-btn-reset whitespace-nowrap">Reset</a>
                        </div>
                    </div>
                </div>

                <datalist id="daftar-rekomendasi-barang-stok-opname">
                    @foreach ($daftarBarang as $namaBarang)
                        <option value="{{ $namaBarang }}"></option>
                    @endforeach
                </datalist>
            </div>
        </form>

        <div id="stok-opname-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Dari</th>
                            <th class="px-4 py-3">Ke</th>
                            <th class="px-4 py-3">Qty</th>
                            @if (auth()->user()->hasPermission('stok_opname.manage'))
                                <th class="px-4 py-3">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($riwayat as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ optional($item->tanggal_stok_opname)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->barang?->nama_barang }}</td>
                                <td class="px-4 py-3">{{ str($item->dari_kondisi)->replace('_', ' ')->title() }}</td>
                                <td class="px-4 py-3">{{ str($item->ke_kondisi)->replace('_', ' ')->title() }}</td>
                                <td class="px-4 py-3">{{ $item->qty }}</td>
                                @if (auth()->user()->hasPermission('stok_opname.manage'))
                                    <td class="px-4 py-3">
                                        <div class="table-actions">
                                            <a href="{{ route('stok-opname.edit', $item->id) }}" class="table-action table-action--neutral">Edit</a>
                                            <form action="{{ route('stok-opname.hapus', $item->id) }}" method="POST" onsubmit="return confirm('Hapus stok opname ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="table-action table-action--danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->isManager() ? 7 : 6 }}" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat stok opname.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
