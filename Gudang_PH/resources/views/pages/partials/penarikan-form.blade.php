@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? '';
    $showCancelLink = $showCancelLink ?? true;
@endphp

<section class="grid gap-6 xl:grid-cols-3">
    <form method="POST" action="{{ route('barang-keluar.simpan') }}" class="contents">
        @csrf
        <div class="brand-card {{ $wrapperClass }} xl:col-span-1">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">{{ $isManager ? 'Form Barang Keluar' : 'Form Permintaan Barang Keluar' }}</h2>
                </div>

            </div>

            <div class="mt-6 grid gap-4">
                <div class="grid gap-2">
                    <label for="tanggal_penarikan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal {{ $isManager ? 'Barang Keluar' : 'Permintaan' }}</label>
                    <input id="tanggal_penarikan" name="tanggal_penarikan" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_penarikan', now()->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                    @error('tanggal_penarikan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2">
                    <label for="ruangan_name_display" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan</label>
                    <input type="hidden" name="ruangan_id" id="ruangan_id_hidden_penarikan" value="{{ old('ruangan_id', $ruanganTerpilih ?? '') }}">
                    <input id="ruangan_name_display" name="ruangan_name_display" type="text" list="daftar-ruangan-penarikan" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" placeholder="Belum dipilih" value="{{ $ruanganNameTerpilih ?? '' }}" autocomplete="off">
                    <datalist id="daftar-ruangan-penarikan">
                        <option value="">Belum dipilih</option>
                        @foreach (($ruanganList ?? collect()) as $ruangan)
                            <option value="{{ $ruangan->nama_ruangan }}" data-id="{{ $ruangan->id }}">{{ $ruangan->nama_ruangan }} @if($ruangan->pic) — PIC: {{ $ruangan->pic->username }} @endif</option>
                        @endforeach
                    </datalist>
                    @error('ruangan_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2">
                    <label for="ulasan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ulasan</label>
                    <div class="relative">
                        <textarea id="ulasan" name="ulasan" class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="{{ $isManager ? 'Tulis ulasan barang keluar...' : 'Tulis kebutuhan barang keluar...' }}">{{ old('ulasan') }}</textarea>
                    </div>
                    @error('ulasan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                @unless ($isManager)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Permintaan guru akan masuk ke manager terlebih dahulu. Stok baru berkurang setelah disetujui.
                    </div>
                @endunless
            </div>

            <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                <button type="submit" class="brand-btn-primary">{{ $isManager ? 'Simpan' : 'Kirim Permintaan' }}</button>
                @if ($showCancelLink)
                    <a href="{{ route('barang-keluar') }}" class="brand-btn-secondary">Batal</a>
                @endif
            </div>
        </div>

        <div class="brand-card {{ $wrapperClass }} xl:col-span-2">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">Tambah Barang</h2>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="brand-btn-primary whitespace-nowrap" data-add-item>+ Tambah Barang</button>
                </div>
            </div>

            @if ($errors->has('global'))
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $errors->first('global') }}
                </div>
            @endif

            @if ($errors->has('items'))
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $errors->first('items') }}
                </div>
            @endif

            <datalist id="daftar-barang-keluar">
                @foreach ($barangList as $barang)
                    <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}" data-barang-id="{{ $barang->id }}"></option>
                @endforeach
            </datalist>

            <div class="mt-6 space-y-4" data-items-wrapper>
                @foreach ($items as $index => $item)
                    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row>
                        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end">
                            <label class="flex flex-col gap-[6px]">
                                <span class="filter-field__label">Cari Barang</span>
                                <div class="relative">
                                    <input id="barang-keluar-item-{{ $index }}" name="items[{{ $index }}][barang_nama]" type="text" data-rich-autocomplete="daftar-barang-keluar" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" class="brand-input w-full bg-white pr-4" value="{{ old('items.' . $index . '.barang_nama', $item['barang_nama'] ?? '') }}" placeholder="Ketik nama barang...">
                                </div>
                                <input type="hidden" name="items[{{ $index }}][barang_id]" value="{{ $item['barang_id'] ?? '' }}">
                            </label>

                            <label class="flex flex-col gap-[6px]">
                                <span class="filter-field__label whitespace-nowrap">Baik</span>
                                <input type="number" name="items[{{ $index }}][qty_baik]" class="brand-input w-full bg-white" value="{{ $item['qty_baik'] ?? 0 }}" min="0">
                            </label>

                            <label class="flex flex-col gap-[6px]">
                                <span class="filter-field__label whitespace-nowrap">Kurang Baik</span>
                                <input type="number" name="items[{{ $index }}][qty_kurang_baik]" class="brand-input w-full bg-white" value="{{ $item['qty_kurang_baik'] ?? 0 }}" min="0">
                            </label>

                            <label class="flex flex-col gap-[6px]">
                                <span class="filter-field__label whitespace-nowrap">Rusak</span>
                                <input type="number" name="items[{{ $index }}][qty_rusak]" class="brand-input w-full bg-white" value="{{ $item['qty_rusak'] ?? 0 }}" min="0">
                            </label>

                            <button type="button" class="table-action table-action--danger" data-remove-item>Hapus</button>

                            @if ($errors->has('items.' . $index . '.barang_nama') || $errors->has('items.' . $index . '.qty_baik'))
                                <div class="lg:col-span-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                    @error('items.' . $index . '.barang_nama')
                                        <p>{{ $message }}</p>
                                    @enderror
                                    @error('items.' . $index . '.qty_baik')
                                        <p>{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                <div class="font-semibold text-slate-900">Total barang: <span data-total-items>{{ count($items) }}</span></div>
            </div>
        </div>
    </form>
</section>

<script>
    (() => {
        const input = document.getElementById('ruangan_name_display');
        const hidden = document.getElementById('ruangan_id_hidden_penarikan');
        const datalist = document.getElementById('daftar-ruangan-penarikan');

        if (!input || !hidden || !datalist) {
            return;
        }

        const syncHidden = () => {
            const value = input.value.trim();

            if (value === '' || value.toLowerCase() === 'belum dipilih') {
                hidden.value = '';
                return;
            }

            const option = Array.from(datalist.options).find((item) => item.value === value);
            hidden.value = option?.dataset.id ?? '';
        };

        input.addEventListener('input', syncHidden);
        input.addEventListener('change', syncHidden);
        syncHidden();
    })();
</script>

<template id="penarikan-item-template">
    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row>
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end">
            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label">Cari Barang</span>
                <div class="relative">
                    <input id="__ID__" name="__NAME__[barang_nama]" type="text" data-rich-autocomplete="daftar-barang-keluar" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" class="brand-input w-full bg-white pr-4" value="" placeholder="Ketik nama barang...">
                </div>
                <input type="hidden" name="__NAME__[barang_id]" value="">
            </label>

            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label whitespace-nowrap">Baik</span>
                <input type="number" name="__NAME__[qty_baik]" class="brand-input w-full bg-white" value="0" min="0">
            </label>

            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label whitespace-nowrap">Kurang Baik</span>
                <input type="number" name="__NAME__[qty_kurang_baik]" class="brand-input w-full bg-white" value="0" min="0">
            </label>

            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label whitespace-nowrap">Rusak</span>
                <input type="number" name="__NAME__[qty_rusak]" class="brand-input w-full bg-white" value="0" min="0">
            </label>

            <button type="button" class="table-action table-action--danger" data-remove-item>Hapus</button>
        </div>
    </div>
</template>

<script>
    (() => {
        const wrapper = document.querySelector('[data-items-wrapper]');
        const addButton = document.querySelector('[data-add-item]');
        const template = document.getElementById('penarikan-item-template');
        const totalItems = document.querySelector('[data-total-items]');

        if (!wrapper || !addButton || !template || !totalItems) {
            return;
        }

        const updateTotal = () => {
            totalItems.textContent = wrapper.querySelectorAll('[data-item-row]').length;
        };

        const bindRemoveButtons = () => {
            wrapper.querySelectorAll('[data-remove-item]').forEach((button) => {
                button.onclick = () => {
                    if (wrapper.querySelectorAll('[data-item-row]').length === 1) {
                        return;
                    }
                    button.closest('[data-item-row]')?.remove();
                    updateTotal();
                };
            });
        };

        addButton.addEventListener('click', () => {
            const indices = Array.from(wrapper.querySelectorAll('[data-item-row]')).map((row) => {
                const input = row.querySelector('input[name$="[barang_nama]"]');
                const match = input?.name?.match(/items\[(\d+)\]\[barang_nama\]/);
                return match ? Number(match[1]) : -1;
            });
            const index = indices.length ? Math.max(...indices) + 1 : 0;
            const fieldName = `items[${index}]`;
            const fieldId = `barang-keluar-item-${index}`;
            let html = template.innerHTML.replaceAll('__NAME__', fieldName);
            html = html.replaceAll('__ID__', fieldId);
            wrapper.insertAdjacentHTML('beforeend', html);
            bindRemoveButtons();


            window.initRichAutocomplete?.();
            updateTotal();
        });

        bindRemoveButtons();


        window.initRichAutocomplete?.();
        updateTotal();
    })();
</script>