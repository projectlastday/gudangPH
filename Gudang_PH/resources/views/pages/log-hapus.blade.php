@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold">Log Hapus</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('log-hapus.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('log-hapus.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                <form method="POST" action="{{ route('log-hapus.pulihkan-semua') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary">Pulihkan Semua</button>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        <form method="GET" action="{{ route('log-hapus') }}" class="mt-6 filter-panel p-8">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Nama Barang</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="log-hapus-search" type="text" name="cari" value="{{ request('cari') }}" list="daftar-rekomendasi-log-hapus-data" class="filter-search__input pr-4" placeholder="Cari barang...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Pelaku</span>
                        <div class="filter-search">
                            <input id="log-hapus-pelaku" type="text" name="pelaku" value="{{ request('pelaku') }}" list="daftar-rekomendasi-log-hapus-pelaku" class="brand-input w-full bg-white" placeholder="Cari username pelaku...">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-log-hapus-data">
                    @foreach ($daftarData as $namaData)
                        <option value="{{ $namaData }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-log-hapus-pelaku">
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
                        <a href="{{ route('log-hapus') }}" class="brand-btn-reset whitespace-nowrap">Reset</a>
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
                        <th class="px-4 py-3">Aksi</th>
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
                            <td class="px-4 py-3">
                                @if ($item->nama_tabel === 'kategori' && $item->bisa_dipulihkan)
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('log-hapus.pulihkan-kategori', $item->data_id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="table-action table-action--primary">Pulihkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('log-hapus.hapus-kategori', $item->data_id) }}" onsubmit="return confirm('Hapus permanen data ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action table-action--danger">Hapus</button>
                                        </form>
                                    </div>
                                @elseif ($item->nama_tabel === 'ruangan' && $item->bisa_dipulihkan)
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('log-hapus.pulihkan-ruangan', $item->data_id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="table-action table-action--primary">Pulihkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('log-hapus.hapus-ruangan', $item->data_id) }}" onsubmit="return confirm('Hapus permanen data ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action table-action--danger">Hapus</button>
                                        </form>
                                    </div>
                                @elseif ($item->nama_tabel === 'barang' && $item->bisa_dipulihkan)
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('log-hapus.pulihkan-barang', $item->data_id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="table-action table-action--primary">Pulihkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('log-hapus.hapus-barang', $item->data_id) }}" onsubmit="return confirm('Hapus permanen data ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action table-action--danger">Hapus</button>
                                        </form>
                                    </div>
                                @elseif ($item->nama_tabel === 'barang_masuk' && $item->bisa_dipulihkan)
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('log-hapus.pulihkan-barang-masuk', $item->data_id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="table-action table-action--primary">Pulihkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('log-hapus.hapus-barang-masuk', $item->data_id) }}" onsubmit="return confirm('Hapus permanen data ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action table-action--danger">Hapus</button>
                                        </form>
                                    </div>
                                @elseif ($item->nama_tabel === 'penarikan' && $item->bisa_dipulihkan)
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('log-hapus.pulihkan-penarikan', $item->data_id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="table-action table-action--primary">Pulihkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('log-hapus.hapus-penarikan', $item->data_id) }}" onsubmit="return confirm('Hapus permanen data ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="table-action table-action--danger">Hapus</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="table-action table-action--neutral opacity-60">Belum tersedia</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada log hapus.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
