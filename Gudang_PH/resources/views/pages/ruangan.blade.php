@extends('layouts.app')

@section('content')
    @php($showRuanganDetail = filled($detailRuangan ?? null))
    @php($hasRuanganFormErrors = (! $showRuanganDetail) && (request()->boolean('open_form') || $errors->has('nama_ruangan') || $errors->has('tipe_ruangan') || $errors->has('pic_user_id') || $errors->has('tanggal')))
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div><h2 class="text-lg font-semibold">Data Ruangan</h2></div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('ruangan.export.docx', request()->all()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('ruangan.export.pdf', request()->all()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if (auth()->user()->hasPermission('ruangan.manage'))
                    @if ($showRuanganDetail)
                        <a href="{{ route('ruangan', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">Tambah Ruangan</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#ruangan-form-inline" data-toggle-open-text="Tutup Form Ruangan" data-toggle-closed-text="Tambah Ruangan" aria-expanded="{{ $hasRuanganFormErrors ? 'true' : 'false' }}" aria-controls="ruangan-form-inline">Tambah Ruangan</button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))<div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>@endif

        @if (auth()->user()->hasPermission('ruangan.manage') && ! $showRuanganDetail)
            <div id="ruangan-form-inline" class="mt-6 {{ $hasRuanganFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                @include('pages.partials.ruangan-form', ['wrapperClass' => 'w-full max-w-none brand-card-soft-accent', 'isInline' => true])
            </div>
        @endif

        @if ($detailRuangan && auth()->user()->hasPermission('ruangan.manage'))
            <div class="mt-6" id="ruangan-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('ruangan', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.ruangan-detail-content', ['isInline' => true, 'wrapperClass' => 'grid gap-6 xl:grid-cols-3'])
            </div>
        @endif

        <form method="GET" action="{{ route('ruangan') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#ruangan-table-area">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Nama Ruangan</span><input type="text" name="cari" value="{{ request('cari') }}" list="daftar-ruangan-filter" class="brand-input w-full bg-white" placeholder="Cari ruangan..."></label>
                    <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Nama PIC</span><input type="text" name="pic" value="{{ request('pic') }}" list="daftar-pic-filter" class="brand-input w-full bg-white" placeholder="Cari PIC..."></label>
                </div>
                <datalist id="daftar-ruangan-filter">@foreach ($daftarRuangan as $namaRuangan)<option value="{{ $namaRuangan }}"></option>@endforeach</datalist>
                <datalist id="daftar-pic-filter">@foreach ($daftarPic as $picNama)<option value="{{ $picNama }}"></option>@endforeach</datalist>
                <datalist id="daftar-barang-filter">@foreach ($daftarBarang as $namaBarang)<option value="{{ $namaBarang }}"></option>@endforeach</datalist>
                <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Filter Barang</span><input type="text" name="barang" value="{{ request('barang') }}" list="daftar-barang-filter" class="brand-input w-full bg-white" placeholder="Cari barang di ruangan..."></label>
                <div class="w-full border-t border-gray-200 pt-4" style="display:flex; gap:1rem; align-items:flex-end;">
                    <label class="flex flex-col gap-[6px]" style="flex:1;"><span class="filter-field__label">Mulai</span><input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white"></label>
                    <label class="flex flex-col gap-[6px]" style="flex:1;"><span class="filter-field__label">Selesai</span><input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white"></label>
                    <div class="flex items-end" style="margin-left:auto;"><a href="{{ route('ruangan') }}" class="brand-btn-reset whitespace-nowrap">Reset</a></div>
                </div>
            </div>
        </form>

        <div id="ruangan-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead"><tr><th class="px-4 py-3">No</th><th class="px-4 py-3">Nama Ruangan</th><th class="px-4 py-3">Nama PIC</th><th class="px-4 py-3">Jumlah Barang</th><th class="px-4 py-3">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($data as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->nama_ruangan }}</td>
                                <td class="px-4 py-3">{{ $item->pic?->username ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $item->stok_count }}</td>
                                <td class="px-4 py-3"><div class="table-actions"><a href="{{ ($detailId ?? 0) === $item->id ? route('ruangan', request()->except(['detail', 'open_form'])) : route('ruangan', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : 'Detail' }}</a></div></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada ruangan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
