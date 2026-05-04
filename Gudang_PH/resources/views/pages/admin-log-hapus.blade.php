@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="text-lg font-semibold text-slate-900">Log Hapus Akun</h2>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('admin.akun.log-hapus.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('admin.akun.log-hapus.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                <form method="POST" action="{{ route('admin.akun.log-hapus.pulihkan-semua') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary">Pulihkan Semua</button>
                </form>
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        @if ($errors->has('akun'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first('akun') }}</div>
        @endif

        <form method="GET" action="{{ route('admin.akun.log-hapus') }}" class="mt-6 filter-panel p-8">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Akun</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-log-hapus-akun-search" type="text" name="cari" value="{{ request('cari') }}" list="daftar-rekomendasi-admin-log-hapus-akun" class="filter-search__input pr-4" placeholder="Cari username...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Cari Pelaku</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-log-hapus-pelaku-search" type="text" name="pelaku" value="{{ request('pelaku') }}" list="daftar-rekomendasi-admin-log-hapus-pelaku" class="filter-search__input pr-4" placeholder="Cari pelaku...">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-admin-log-hapus-akun">
                    @foreach ($daftarAkun as $akun)
                        <option value="{{ $akun }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-admin-log-hapus-pelaku">
                    @foreach ($daftarPelaku as $pelaku)
                        <option value="{{ $pelaku }}"></option>
                    @endforeach
                </datalist>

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
                            <a href="{{ route('admin.akun.log-hapus') }}" class="brand-btn-reset">Reset</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="mt-6 brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        <th>No</th>
                        <th>Waktu</th>
                        <th>Akun</th>
                        <th>Pelaku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($data as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ optional($item->created_at)->format('d/m/Y H:i') }}</td>
                            <td class="font-medium text-slate-900">{{ $item->nama_data }}</td>
                            <td>{{ $item->user?->username ?? '-' }}</td>
                            <td>
                                <div class="table-actions">
                                    <form method="POST" action="{{ route('admin.akun.pulihkan', $item->data_id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="table-action table-action--primary">Pulihkan</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.akun.hapus-permanen', $item->data_id) }}" onsubmit="return confirm('Hapus permanen akun ini? Data tidak bisa dipulihkan lagi.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="table-action table-action--danger">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada log hapus akun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
