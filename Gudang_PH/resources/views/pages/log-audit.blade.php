@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Log Edit</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('log-edit.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('log-edit.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('log-edit') }}" class="mt-6 filter-panel p-8">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Barang</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="log-edit-search" type="text" name="cari" value="{{ request('cari') }}" list="daftar-rekomendasi-log-edit-data" class="filter-search__input pr-4" placeholder="Cari barang...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Pelaku</span>
                        <div class="filter-search">
                            <input id="log-edit-pelaku" type="text" name="pelaku" value="{{ request('pelaku') }}" list="daftar-rekomendasi-log-edit-pelaku" class="brand-input w-full bg-white" placeholder="Cari username pelaku...">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-log-edit-data">
                    @foreach ($daftarData as $namaData)
                        <option value="{{ $namaData }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-log-edit-pelaku">
                    @foreach ($daftarPelaku as $namaPelaku)
                        <option value="{{ $namaPelaku }}"></option>
                    @endforeach
                </datalist>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label">Tampilkan</span>
                    <div class="grid gap-4 md:grid-cols-3 w-full text-sm text-slate-700">
                        @php
                            $tipeDipilih = (array) request('tipe');
                        @endphp

                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="barang" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ in_array('barang', $tipeDipilih) ? 'checked' : '' }}>
                            <span>Barang</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="barang_masuk" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ in_array('barang_masuk', $tipeDipilih) ? 'checked' : '' }}>
                            <span>Barang Masuk</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="penarikan" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ in_array('penarikan', $tipeDipilih) ? 'checked' : '' }}>
                            <span>Barang Keluar</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="stok_opname" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ in_array('stok_opname', $tipeDipilih) ? 'checked' : '' }}>
                            <span>Stok Opname</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="kategori" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ in_array('kategori', $tipeDipilih) ? 'checked' : '' }}>
                            <span>Kategori</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="ruangan" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ in_array('ruangan', $tipeDipilih) ? 'checked' : '' }}>
                            <span>Ruangan</span>
                        </label>
                        <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                            <input type="checkbox" name="tipe[]" value="pindah_barang" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ in_array('pindah_barang', $tipeDipilih) ? 'checked' : '' }}>
                            <span>Pindah Barang</span>
                        </label>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2 w-full">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Mulai</span>
                        <input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white">
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Selesai</span>
                        <input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white">
                    </label>
                </div>

                <div class="flex items-end justify-between gap-4 flex-wrap">
                    <div class="grid gap-1">
                        <span class="filter-field__label">Urutkan</span>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="arah" value="desc" class="table-action {{ request('arah', 'desc') === 'desc' ? 'table-action--primary' : 'table-action--neutral' }}">Terbaru</button>
                            <button type="submit" name="arah" value="asc" class="table-action {{ request('arah') === 'asc' ? 'table-action--primary' : 'table-action--neutral' }}">Terlama</button>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 whitespace-nowrap shrink-0">
                        <a href="{{ route('log-edit') }}" class="brand-btn-reset whitespace-nowrap">Reset</a>
                    </div>
                </div>
            </div>
        </form>

        <div class="mt-6 brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pelaku</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Data</th>
                        <th class="px-4 py-3">Kolum</th>
                        <th class="px-4 py-3">Data Lama</th>
                        <th class="px-4 py-3">Data Baru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ optional($item->created_at)->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700 font-medium">{{ $item->user?->username ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ str($item->nama_tabel)->replace('_', ' ')->title() }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_data }}</td>
                            <td class="px-4 py-3 font-medium text-slate-700">{{ $item->jenis_kolom }}</td>
                            <td class="px-4 py-3"><span class="inline-flex rounded-full bg-red-50 px-3 py-1 text-red-600">{{ $item->data_lama ?? '-' }}</span></td>
                            <td class="px-4 py-3"><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-emerald-600">{{ $item->data_baru ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada log edit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
