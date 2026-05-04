@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'contents';
@endphp

<section class="{{ $wrapperClass }}">
    <form method="POST" action="{{ route('barang-masuk.simpan') }}" class="contents" enctype="multipart/form-data">
        @csrf
        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">Form Barang Masuk</h2>
                </div>
            </div>

            <div class="mt-6 grid gap-4">
                <div class="grid gap-2">
                    <label for="tanggal_masuk" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal Masuk</label>
                    <input id="tanggal_masuk" name="tanggal_masuk" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_masuk', now()->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                    @error('tanggal_masuk')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2">
                    <label for="sumber_toko" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Sumber</label>
                    <div class="relative">
                        <input id="sumber_toko" name="sumber_toko" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('sumber_toko') }}" placeholder="Tulis Sumber...">
                    </div>
                    @error('sumber_toko')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2">
                    <label for="dana_keluar" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Dana Keluar <span class="normal-case text-slate-400">(opsional)</span></label>
                    <input id="dana_keluar" name="dana_keluar" type="number" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('dana_keluar') }}" min="0" step="1" placeholder="Tulis jumlah dana keluar...">
                    @error('dana_keluar')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-2">
                    <label for="catatan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan</label>
                    <div class="relative">
                        <textarea id="catatan" name="catatan" class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis catatan tambahan...">{{ old('catatan') }}</textarea>
                    </div>
                    @error('catatan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Transaksi barang masuk akan disimpan dulu sebagai <span class="font-semibold">pending</span>. Manager perlu menyetujui agar stok gudang benar-benar bertambah.
            </div>

            <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                <button type="submit" class="brand-btn-primary">Simpan</button>
                @if (! $isInline)
                    <a href="{{ route('barang-masuk') }}" class="brand-btn-secondary">Batal</a>
                @endif
            </div>
        </div>

        <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">Tambah Barang</h2>
                </div>
                <button type="button" class="brand-btn-primary whitespace-nowrap" data-add-item>+ Tambah Barang</button>
            </div>

            @if ($errors->has('items'))
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $errors->first('items') }}
                </div>
            @endif

            <datalist id="daftar-barang-masuk">
                @foreach ($barangList as $barang)
                    <option value="{{ $barang->nama_barang }}" label="{{ $barang->nama_barang }} — B:{{ $barang->stok_baik }} · KB:{{ $barang->stok_kurang_baik }} · R:{{ $barang->stok_rusak }}"></option>
                @endforeach
            </datalist>

            <div class="mt-6 space-y-4" data-items-wrapper>
                @foreach ($items as $index => $item)
                    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row>
                        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end">
                            <label class="flex flex-col gap-[6px]">
                                <span class="filter-field__label">Cari Barang</span>
                                <div class="relative">
                                    <input id="barang-masuk-item-{{ $index }}" name="items[{{ $index }}][barang_nama]" type="text" list="daftar-barang-masuk" class="brand-input w-full bg-white pr-4" value="{{ old('items.' . $index . '.barang_nama', $item['barang_nama'] ?? '') }}" placeholder="Ketik nama barang...">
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
                <span class="text-slate-500">Ringkasan item transaksi</span>
                <div class="font-semibold text-slate-900">Total item: <span data-total-items>{{ count($items) }}</span></div>
            </div>
        </div>

        <section class="mt-6 brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }} col-span-full w-full min-w-0" style="grid-column: 1 / -1;">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Gambar Transaksi</h2>
                </div>
                <button type="button" class="brand-btn-secondary whitespace-nowrap" data-image-trigger>Tambah Gambar</button>
            </div>

            <div class="mt-6">
                @error('gambar')
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
                @enderror
                @error('gambar.*')
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
                @enderror

                <input id="gambar" name="gambar[]" type="file" accept="image/*" multiple class="hidden" data-image-input>

                <div data-image-empty class="rounded-2xl border border-dashed border-slate-300 px-6 py-10 text-center text-sm text-slate-500">
                    Belum ada gambar untuk transaksi ini.
                </div>

                <div data-image-preview-grid class="hidden w-full flex flex-wrap gap-3 items-start"></div>
            </div>
        </section>
    </form>
</section>

<div data-image-lightbox class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/80 p-4">
    <img data-image-lightbox-preview src="" alt="Preview fullscreen gambar barang masuk" class="max-h-[90vh] max-w-[95vw] rounded-2xl bg-white object-contain shadow-2xl">
</div>

<template id="barang-masuk-item-template">
    <div class="rounded-2xl border border-dashed border-[#f3e3d4] bg-[#fffdf9] p-5" data-item-row>
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end">
            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label">Cari Barang</span>
                <div class="relative">
                    <input id="__ID__" name="__NAME__[barang_nama]" type="text" list="daftar-barang-masuk" class="brand-input w-full bg-white pr-4" value="" placeholder="Ketik nama barang...">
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
        const template = document.getElementById('barang-masuk-item-template');
        const totalItems = document.querySelector('[data-total-items]');
        const imageTrigger = document.querySelector('[data-image-trigger]');
        const imageInput = document.querySelector('[data-image-input]');
        const imageEmpty = document.querySelector('[data-image-empty]');
        const imagePreviewGrid = document.querySelector('[data-image-preview-grid]');
        const imageLightbox = document.querySelector('[data-image-lightbox]');
        const imageLightboxPreview = document.querySelector('[data-image-lightbox-preview]');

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
            const fieldId = `barang-masuk-item-${index}`;
            let html = template.innerHTML.replaceAll('__NAME__', `items[${index}]`);
            html = html.replaceAll('__ID__', fieldId);
            wrapper.insertAdjacentHTML('beforeend', html);
            bindRemoveButtons();

            updateTotal();
        });

        const openImageLightbox = (src) => {
            if (!imageLightbox || !imageLightboxPreview || !src) {
                return;
            }

            imageLightboxPreview.src = src;
            imageLightbox.classList.remove('hidden');
            imageLightbox.classList.add('flex');
        };
        const closeImageLightbox = () => {
            if (!imageLightbox || !imageLightboxPreview) {
                return;
            }

            imageLightbox.classList.add('hidden');
            imageLightbox.classList.remove('flex');
            imageLightboxPreview.src = '';
        };
        const selectedImageFiles = [];
        const syncImageInputFiles = () => {
            if (!imageInput) {
                return;
            }

            const transfer = new DataTransfer();
            selectedImageFiles.forEach((file) => transfer.items.add(file));
            imageInput.files = transfer.files;
        };
        const renderSelectedImages = () => {
            if (!imagePreviewGrid) {
                return;
            }

            if (selectedImageFiles.length === 0) {
                imagePreviewGrid.innerHTML = '';
                imagePreviewGrid.classList.add('hidden');
                imageEmpty?.classList.remove('hidden');
                return;
            }

            imagePreviewGrid.innerHTML = selectedImageFiles.map((file, index) => `
                <button type="button" class="block w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-left sm:w-18" data-image-thumb data-image-src="${URL.createObjectURL(file)}">
                    <img src="${URL.createObjectURL(file)}" alt="Preview gambar ${index + 1}" class="h-16 w-16 object-cover sm:h-[72px] sm:w-[72px]">
                </button>
            `).join('');
            imagePreviewGrid.classList.remove('hidden');
            imageEmpty?.classList.add('hidden');
        };

        imageTrigger?.addEventListener('click', () => imageInput?.click());
        imageInput?.addEventListener('change', (event) => {
            const files = Array.from(event.target.files || []);
            if (files.length === 0) {
                return;
            }

            selectedImageFiles.push(...files);
            syncImageInputFiles();
            renderSelectedImages();
        });
        imagePreviewGrid?.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-image-thumb]');
            if (!trigger) {
                return;
            }

            openImageLightbox(trigger.dataset.imageSrc);
        });
        imageLightbox?.addEventListener('click', (event) => {
            if (event.target === imageLightbox) {
                closeImageLightbox();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeImageLightbox();
            }
        });

        bindRemoveButtons();

        updateTotal();
    })();
</script>
