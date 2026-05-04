@extends('layouts.app')

@section('content')
    @php
        $user = auth()->user();
        $isManager = $user->isManager() || $user->isAdmin();
        $canManage = $user->hasPermission('pindah_barang.manage');
        $canReview = $user->hasPermission('pindah_barang.review');
        $hasFormErrors = request()->boolean('open_form') || $errors->has('tanggal_mutasi') || $errors->has('ruangan_asal_id') || $errors->has('ruangan_tujuan_id') || $errors->has('items') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'items.'));
        $showDetail = filled($detailTransaksi ?? null);
    @endphp

    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div><h2 class="text-lg font-semibold">Pindah Barang</h2></div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('pindah-barang.export.docx', request()->all()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('pindah-barang.export.pdf', request()->all()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @if ($canManage)
                    @if ($showDetail)
                         <a href="{{ route('pindah-barang', array_merge(request()->except(['detail', 'open_form']), ['open_form' => 1])) }}" class="brand-btn-primary">{{ $isManager ? 'Tambah Pindah Barang' : 'Ajukan Pindah Barang' }}</a>
                    @else
                        <button type="button" class="brand-btn-primary" data-toggle-target="#pindah-barang-form-inline" data-toggle-open-text="Tutup Form Pindah" data-toggle-closed-text="{{ $isManager ? 'Tambah Pindah Barang' : 'Ajukan Pindah Barang' }}" aria-expanded="{{ $hasFormErrors ? 'true' : 'false' }}" aria-controls="pindah-barang-form-inline">
                            {{ $hasFormErrors ? 'Tutup Form Pindah' : ($isManager ? 'Tambah Pindah Barang' : 'Ajukan Pindah Barang') }}
                        </button>
                    @endif
                @endif
            </div>
        </div>

        @if (session('success'))<div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ session('error') }}</div>@endif

        @if ($canManage && ! $showDetail)
            <div id="pindah-barang-form-inline" class="mt-6 {{ $hasFormErrors ? '' : 'hidden' }}" data-toggle-panel>
                <section class="grid gap-6 xl:grid-cols-3">
                    <form action="{{ route('pindah-barang.simpan') }}" method="POST" class="contents">
                        @csrf
                        <div class="brand-card brand-card-soft-accent xl:col-span-1">
                            <h2 class="mt-3 text-lg font-semibold text-slate-900">{{ $isManager ? 'Form Pindah Barang' : 'Form Pengajuan Pindah' }}</h2>
                            <div class="mt-6 grid gap-4">
                                <label class="grid gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</span>
                                    <input type="text" name="tanggal_mutasi" value="{{ old('tanggal_mutasi', now()->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" class="brand-input w-full bg-slate-50" placeholder="YYYY-MM-DD HH:MM">
                                    @error('tanggal_mutasi')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </label>
                                <label class="grid gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Asal</span>
                                    <select name="ruangan_asal_id" class="brand-input w-full bg-slate-50">
                                        <option value="">Pilih ruangan asal...</option>
                                        @foreach ($ruanganList as $ruangan)
                                            <option value="{{ $ruangan->id }}" {{ (string) old('ruangan_asal_id') === (string) $ruangan->id ? 'selected' : '' }}>{{ $ruangan->nama_ruangan }}</option>
                                        @endforeach
                                    </select>
                                    @error('ruangan_asal_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </label>
                                <label class="grid gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan Tujuan</span>
                                    <select name="ruangan_tujuan_id" class="brand-input w-full bg-slate-50">
                                        <option value="">Pilih ruangan tujuan...</option>
                                        @foreach ($ruanganList as $ruangan)
                                            <option value="{{ $ruangan->id }}" {{ (string) old('ruangan_tujuan_id') === (string) $ruangan->id ? 'selected' : '' }}>{{ $ruangan->nama_ruangan }}</option>
                                        @endforeach
                                    </select>
                                    @error('ruangan_tujuan_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </label>
                                <label class="grid gap-2">
                                    <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan / Kebutuhan</span>
                                    <textarea name="catatan" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700" placeholder="Tulis alasan atau detail pemindahan...">{{ old('catatan') }}</textarea>
                                    @error('catatan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </label>
                            </div>
                            <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                                <button type="submit" class="brand-btn-primary">Simpan Pindah</button>
                            </div>
                        </div>
                        <div class="brand-card brand-card-soft-accent xl:col-span-2">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="mt-3 text-lg font-semibold text-slate-900">Barang Dipindahkan</h2>
                                <button type="button" class="brand-btn-primary whitespace-nowrap" data-add-item>+ Tambah Barang</button>
                            </div>
                            <datalist id="daftar-barang-pindah-barang">@foreach ($barangList as $barang)<option value="{{ $barang->nama_barang }}"></option>@endforeach</datalist>
                            <div class="mt-6 space-y-4" data-items-wrapper>
                                @foreach ($items as $index => $item)
                                    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row>
                                        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end">
                                            <label class="flex flex-col gap-[6px]">
                                                <span class="filter-field__label">Cari Barang</span>
                                                <input name="items[{{ $index }}][barang_nama]" type="text" list="daftar-barang-pindah-barang" class="brand-input w-full bg-white" value="{{ old('items.' . $index . '.barang_nama', $item['barang_nama'] ?? '') }}" placeholder="Ketik nama barang...">
                                                <input type="hidden" name="items[{{ $index }}][barang_id]" value="{{ $item['barang_id'] ?? '' }}">
                                                @error("items.$index.barang_nama")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                            </label>
                                            <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Baik</span><input type="number" name="items[{{ $index }}][qty_baik]" class="brand-input w-full bg-white" value="{{ $item['qty_baik'] ?? 0 }}" min="0"></label>
                                            <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Kurang Baik</span><input type="number" name="items[{{ $index }}][qty_kurang_baik]" class="brand-input w-full bg-white" value="{{ $item['qty_kurang_baik'] ?? 0 }}" min="0"></label>
                                            <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Rusak</span><input type="number" name="items[{{ $index }}][qty_rusak]" class="brand-input w-full bg-white" value="{{ $item['qty_rusak'] ?? 0 }}" min="0"></label>
                                            <button type="button" class="table-action table-action--danger" data-remove-item>Hapus</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @error('items')<p class="mt-4 text-sm text-red-600 font-medium">{{ $message }}</p>@enderror
                        </div>
                    </form>
                </section>
            </div>
        @endif

        @if ($detailTransaksi)
            <div class="mt-6" id="pindah-barang-detail-inline">
                <div class="mb-3 flex justify-end">
                    <a href="{{ route('pindah-barang', request()->except(['detail', 'open_form'])) }}" class="brand-btn-secondary">Tutup Detail</a>
                </div>
                @include('pages.partials.pindah-barang-detail-form', [
                    'isInline' => true,
                    'wrapperClass' => 'grid gap-6 xl:grid-cols-3',
                    'transaksi' => $detailTransaksi,
                ])
            </div>
        @endif

        <form method="GET" action="{{ route('pindah-barang') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#pindah-barang-table-area">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Ruangan Asal</span><input type="text" name="asal" value="{{ request('asal') }}" list="daftar-ruangan-pindah-barang" class="brand-input w-full bg-white" placeholder="Cari ruangan asal..."></label>
                    <label class="flex flex-col gap-[6px]"><span class="filter-field__label">Ruangan Tujuan</span><input type="text" name="tujuan" value="{{ request('tujuan') }}" list="daftar-ruangan-pindah-barang" class="brand-input w-full bg-white" placeholder="Cari ruangan tujuan..."></label>
                </div>
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Barang</span>
                        <input type="text" name="barang" value="{{ request('barang') }}" list="daftar-barang-pindah-barang-filter" class="brand-input w-full bg-white" placeholder="Cari barang...">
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
                <datalist id="daftar-ruangan-pindah-barang">@foreach ($daftarRuangan as $namaRuangan)<option value="{{ $namaRuangan }}"></option>@endforeach</datalist>
                <datalist id="daftar-barang-pindah-barang-filter">@foreach ($daftarBarang as $namaBarang)<option value="{{ $namaBarang }}"></option>@endforeach</datalist>
                
                <div class="w-full border-t border-gray-200 pt-4" style="display:flex; gap:1rem; align-items:flex-end;">
                    <label class="flex flex-col gap-[6px]" style="flex:1;"><span class="filter-field__label">Mulai</span><input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white"></label>
                    <label class="flex flex-col gap-[6px]" style="flex:1;"><span class="filter-field__label">Selesai</span><input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white"></label>
                    <div class="flex items-end" style="margin-left:auto;"><a href="{{ route('pindah-barang') }}" class="brand-btn-reset whitespace-nowrap">Reset</a></div>
                </div>
            </div>
        </form>

        <div id="pindah-barang-table-area" class="mt-6">
            <div class="brand-table-wrap">
                <table class="brand-table">
                    <thead class="brand-thead">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Asal</th>
                            <th class="px-4 py-3">Tujuan</th>
                            <th class="px-4 py-3">Jumlah Barang</th>
                            <th class="px-4 py-3">Pengaju</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($data as $item)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-500">{{ optional($item->tanggal_mutasi)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <span class="status-badge status-badge--{{ $item->status === 'approved' ? 'approved' : ($item->status === 'rejected' ? 'rejected' : 'pending') }}">
                                        {{ $item->status === 'approved' ? 'Disetujui' : ($item->status === 'rejected' ? 'Ditolak' : 'Pending') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->asal?->nama_ruangan ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->tujuan?->nama_ruangan ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-slate-600">{{ $item->detail_count }} barang</td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    <div class="flex flex-col">
                                        <span>{{ $item->pembuat?->username ?? '-' }}</span>
                                        @if ($item->reviewer)
                                            <span class="text-[10px] uppercase tracking-wider text-slate-400">Ditinjau: {{ $item->reviewer->username }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="table-actions">
                                        <a href="{{ ($detailId ?? 0) === $item->id ? route('pindah-barang', request()->except(['detail', 'open_form'])) : route('pindah-barang', array_merge(request()->except(['detail', 'open_form']), ['detail' => $item->id])) }}" class="table-action table-action--neutral">{{ ($detailId ?? 0) === $item->id ? 'Tutup' : ($canReview && $item->status === 'pending' ? 'Review' : 'Detail') }}</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isManager ? 8 : 7 }}" class="px-4 py-6 text-center text-slate-500">Belum ada pindah barang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <template id="pindah-barang-item-template"><div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row><div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end"><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Cari Barang</span><input name="__NAME__[barang_nama]" type="text" list="daftar-barang-pindah-barang" class="brand-input w-full bg-white" placeholder="Ketik nama barang..."><input type="hidden" name="__NAME__[barang_id]" value=""></label><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Baik</span><input type="number" name="__NAME__[qty_baik]" class="brand-input w-full bg-white" value="0" min="0"></label><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Kurang Baik</span><input type="number" name="__NAME__[qty_kurang_baik]" class="brand-input w-full bg-white" value="0" min="0"></label><label class="flex flex-col gap-[6px]"><span class="filter-field__label">Rusak</span><input type="number" name="__NAME__[qty_rusak]" class="brand-input w-full bg-white" value="0" min="0"></label><button type="button" class="table-action table-action--danger" data-remove-item>Hapus</button></div></div></template>

    <script>
        (() => {
            const wrapper = document.querySelector('#pindah-barang-form-inline [data-items-wrapper]');
            const addButton = document.querySelector('#pindah-barang-form-inline [data-add-item]');
            const template = document.getElementById('pindah-barang-item-template');
            if (!wrapper || !addButton || !template) return;
            const bindRemoveButtons = () => wrapper.querySelectorAll('[data-remove-item]').forEach((button) => { button.onclick = () => { if (wrapper.querySelectorAll('[data-item-row]').length === 1) return; button.closest('[data-item-row]')?.remove(); }; });
            addButton.addEventListener('click', () => {
                const indices = Array.from(wrapper.querySelectorAll('[data-item-row]')).map((row) => {
                    const input = row.querySelector('input[name$="[barang_nama]"]');
                    const match = input?.name?.match(/items\[(\d+)\]\[barang_nama\]/);
                    return match ? Number(match[1]) : -1;
                });
                const index = indices.length ? Math.max(...indices) + 1 : 0;
                wrapper.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__NAME__', `items[${index}]`));
                bindRemoveButtons();
            });
            bindRemoveButtons();
        })();
    </script>
@endsection
