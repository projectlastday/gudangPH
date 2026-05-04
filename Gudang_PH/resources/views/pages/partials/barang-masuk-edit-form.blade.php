@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
@endphp

<section class="{{ $wrapperClass }}">
        <form method="POST" id="barang-masuk-update-form" action="{{ route('barang-masuk.update', $transaksi->id) }}" class="contents" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#e87722]">
                            Barang Masuk
                        </div>
                        <h2 class="mt-3 text-lg font-semibold text-slate-900">Edit Barang Masuk</h2>
                        <div class="mt-3 inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $transaksi->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($transaksi->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">{{ $transaksi->status === 'approved' ? 'Disetujui' : ($transaksi->status === 'rejected' ? 'Ditolak' : 'Pending') }}</div>
                    </div>
                </div>

                <div class="mt-6 grid gap-4">
                    <div class="grid gap-2">
                        <label for="tanggal_masuk" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal Masuk</label>
                        <input id="tanggal_masuk" name="tanggal_masuk" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_masuk', optional($transaksi->tanggal_masuk)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                        @error('tanggal_masuk')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="sumber_toko" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Sumber</label>
                        <div class="relative">
                            <input id="sumber_toko" name="sumber_toko" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('sumber_toko', $transaksi->sumber_toko) }}" placeholder="Tulis sumber...">
                        </div>
                        @error('sumber_toko')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="dana_keluar" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Dana Keluar</label>
                        <input id="dana_keluar" name="dana_keluar" type="number" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('dana_keluar', $transaksi->dana_keluar) }}" min="0" step="1" placeholder="Tulis jumlah dana keluar...">
                        @error('dana_keluar')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="catatan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Catatan</label>
                        <div class="relative">
                            <textarea id="catatan" name="catatan" class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis catatan tambahan...">{{ old('catatan', $transaksi->catatan) }}</textarea>
                        </div>
                        @error('catatan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if ($transaksi->reviewer)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        Ditinjau oleh <span class="font-semibold text-slate-900">{{ $transaksi->reviewer->username }}</span>
                        @if ($transaksi->reviewed_at)
                            pada {{ $transaksi->reviewed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                        @endif
                        @if ($transaksi->rejection_reason)
                            <div class="mt-2 text-red-700">Alasan: {{ $transaksi->rejection_reason }}</div>
                        @endif
                    </div>
                @endif

                @if ($errors->has('barang_masuk'))
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                        {{ $errors->first('barang_masuk') }}
                    </div>
                @endif

                <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                    <button type="submit" form="barang-masuk-update-form" class="brand-btn-primary">Update</button>
                    @if (! $isInline)
                        <a href="{{ route('barang-masuk') }}" class="brand-btn-secondary">Batal</a>
                    @endif
                    <button type="button" class="brand-btn-danger whitespace-nowrap" id="open-delete-modal">
                        Hapus Transaksi
                    </button>
                </div>

                @if ($transaksi->status === 'pending')
                    <div class="mt-4 border-t border-gray-100 pt-4">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tinjau Barang Masuk</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="submit-approve-btn" class="brand-btn-primary">Setujui</button>
                        </div>
                        <div class="mt-3 grid gap-3">
                            <label class="grid gap-2">
                                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Alasan Penolakan</span>
                                <textarea name="rejection_reason_input" id="rejection_reason_input" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis alasan penolakan...">{{ old('rejection_reason') }}</textarea>
                            </label>
                            @error('rejection_reason')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            <button type="button" id="submit-reject-btn" class="brand-btn-danger justify-self-start">Tolak</button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 class="mt-3 text-lg font-semibold text-slate-900">Edit Barang</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if (auth()->user()->hasPermission('export.docx'))
                            <a href="{{ route('barang-masuk.detail.export.docx', $transaksi->id) }}" class="table-action table-action--neutral" title="Export DOCX">DOCX</a>
                        @endif
                        @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                            <a href="{{ route('barang-masuk.detail.export.pdf', $transaksi->id) }}" class="table-action table-action--neutral" title="Export PDF">PDF</a>
                        @endif
                        <button type="button" class="brand-btn-primary whitespace-nowrap" data-add-item>+ Tambah Barang</button>
                    </div>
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
                        <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-5" data-item-row>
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

            @php
                $gambarList = collect($transaksi->gambar_paths ?? []);
                if ($gambarList->isEmpty() && $transaksi->gambar_path) {
                    $gambarList->push($transaksi->gambar_path);
                }
                $gambarList = $gambarList->filter()->values();
            @endphp
            <section class="mt-6 brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }} col-span-full w-full min-w-0" style="grid-column: 1 / -1;">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Gambar Transaksi</h2>
                        <p class="mt-1 text-sm text-slate-500">Tambahkan bukti foto pembelian atau nota.</p>
                    </div>
                    <button type="button" class="brand-btn-secondary whitespace-nowrap" data-image-trigger>
                        {{ $gambarList->isNotEmpty() ? 'Tambah Gambar Lagi' : 'Tambah Gambar' }}
                    </button>
                </div>

                <div class="mt-6">
                    @if ($errors->has('gambar'))
                        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                            {{ $errors->first('gambar') }}
                        </div>
                    @endif
                    @error('gambar.*')
                        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $message }}</div>
                    @enderror

                    <input id="gambar" name="gambar[]" type="file" accept="image/*" multiple class="hidden" data-image-input>

                    <div data-image-empty class="rounded-2xl border border-dashed border-slate-300 px-6 py-10 text-center text-sm text-slate-500 {{ $gambarList->isNotEmpty() ? 'hidden' : '' }}">
                        Belum ada gambar untuk transaksi ini.
                    </div>

                    <div data-image-preview-grid class="{{ $gambarList->isNotEmpty() ? 'flex' : 'hidden' }} w-full flex-wrap gap-3 items-start">
                        @foreach ($gambarList as $path)
                            <button type="button" class="block w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-left sm:w-[72px]" data-image-thumb data-image-src="{{ asset($path) }}">
                                <img src="{{ asset($path) }}" alt="Gambar transaksi {{ $transaksi->sumber_toko }}" class="h-16 w-16 object-cover sm:h-[72px] sm:w-[72px]">
                            </button>
                        @endforeach
                    </div>
                </div>
            </section>
        </form>

        <div data-image-lightbox class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/80 p-4">
            <img data-image-lightbox-preview src="" alt="Preview fullscreen gambar barang masuk" class="max-h-[90vh] max-w-[95vw] rounded-2xl bg-white object-contain shadow-2xl">
        </div>

        {{-- Hidden Approval Forms --}}
        <form id="barang-masuk-approve-form" action="{{ route('barang-masuk.setujui', $transaksi->id) }}" method="POST" class="hidden">
            @csrf
            @method('PATCH')
        </form>

        <form id="barang-masuk-reject-form" action="{{ route('barang-masuk.tolak', $transaksi->id) }}" method="POST" class="hidden">
            @csrf
            @method('PATCH')
            <input type="hidden" name="rejection_reason" id="rejection_reason_hidden">
        </form>

        <form id="barang-masuk-delete-form" action="{{ route('barang-masuk.hapus', $transaksi->id) }}" method="POST">
            @csrf
            @method('DELETE')
            <input type="hidden" name="restore_stock" id="restore_stock" value="1">
        </form>
    </section>

    <div id="delete-barang-masuk-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/45 px-4">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
            <div class="space-y-2">
                <h3 class="text-lg font-semibold text-slate-900">Hapus Barang Masuk</h3>
                <p class="text-sm leading-6 text-slate-600">Pilih apakah stok dari transaksi ini ingin dikembalikan ke barang atau tidak.</p>
            </div>

            <div class="mt-6 grid gap-3">
                <button type="button" id="delete-with-restore" class="brand-btn-primary w-full justify-center">Kembalikan Stok</button>
                <button type="button" id="delete-without-restore" class="brand-btn-secondary w-full justify-center">Tidak Kembalikan Stok</button>
                <button type="button" data-close-delete-modal class="text-sm font-medium text-slate-500 transition hover:text-slate-700">Batal</button>
            </div>
        </div>
    </div>

    <template id="barang-masuk-item-template">
        <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-5" data-item-row>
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
            const deleteForm = document.getElementById('barang-masuk-delete-form');
            const restoreInput = document.getElementById('restore_stock');
            const openDeleteModal = document.getElementById('open-delete-modal');
            const deleteModal = document.getElementById('delete-barang-masuk-modal');
            const deleteWithRestore = document.getElementById('delete-with-restore');
            const deleteWithoutRestore = document.getElementById('delete-without-restore');
            const imageTrigger = document.querySelector('[data-image-trigger]');
            const imageInput = document.querySelector('[data-image-input]');
            const imageEmpty = document.querySelector('[data-image-empty]');
            const imagePreviewGrid = document.querySelector('[data-image-preview-grid]');
            const imageLightbox = document.querySelector('[data-image-lightbox]');
            const imageLightboxPreview = document.querySelector('[data-image-lightbox-preview]');
            const closeDeleteModal = () => {
                if (!deleteModal) {
                    return;
                }

                deleteModal.classList.add('hidden');
                deleteModal.classList.remove('flex');
            };
            const showDeleteModal = () => {
                if (!deleteModal) {
                    return;
                }

                deleteModal.classList.remove('hidden');
                deleteModal.classList.add('flex');
            };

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
                const index = wrapper.querySelectorAll('[data-item-row]').length;
                const fieldId = `barang-masuk-item-${index}`;
                let html = template.innerHTML.replaceAll('__NAME__', `items[${index}]`);
                html = html.replaceAll('__ID__', fieldId);
                wrapper.insertAdjacentHTML('beforeend', html);
                bindRemoveButtons();

                updateTotal();
            });

            openDeleteModal?.addEventListener('click', showDeleteModal);
            deleteModal?.querySelectorAll('[data-close-delete-modal]').forEach((button) => {
                button.addEventListener('click', closeDeleteModal);
            });
            deleteModal?.addEventListener('click', (event) => {
                if (event.target === deleteModal) {
                    closeDeleteModal();
                }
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
                if (!imagePreviewGrid || selectedImageFiles.length === 0) {
                    return;
                }

                const previewHtml = selectedImageFiles.map((file, index) => `
                    <button type="button" class="block w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-left sm:w-[72px]" data-image-thumb data-image-src="${URL.createObjectURL(file)}">
                        <img src="${URL.createObjectURL(file)}" alt="Preview gambar baru ${index + 1}" class="h-16 w-16 object-cover sm:h-[72px] sm:w-[72px]">
                    </button>
                `).join('');

                imagePreviewGrid.innerHTML = `${imagePreviewGrid.dataset.existingHtml || imagePreviewGrid.innerHTML}${previewHtml}`;
                imagePreviewGrid.classList.remove('hidden');
                imageEmpty?.classList.add('hidden');
            };

            if (imagePreviewGrid) {
                imagePreviewGrid.dataset.existingHtml = imagePreviewGrid.innerHTML;
            }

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
            deleteWithRestore?.addEventListener('click', () => {
                if (!deleteForm || !restoreInput) {
                    return;
                }

                restoreInput.value = '1';
                deleteForm.submit();
            });
            deleteWithoutRestore?.addEventListener('click', () => {
                if (!deleteForm || !restoreInput) {
                    return;
                }

                restoreInput.value = '0';
                deleteForm.submit();
            });

            // Handle Approval and Rejection
            const approveBtn = document.getElementById('submit-approve-btn');
            const rejectBtn = document.getElementById('submit-reject-btn');
            const approveForm = document.getElementById('barang-masuk-approve-form');
            const rejectForm = document.getElementById('barang-masuk-reject-form');
            const rejectionReasonInput = document.getElementById('rejection_reason_input');
            const rejectionReasonHidden = document.getElementById('rejection_reason_hidden');

            approveBtn?.addEventListener('click', () => {
                if (confirm('Setujui transaksi barang masuk ini?')) {
                    approveForm.submit();
                }
            });

            rejectBtn?.addEventListener('click', () => {
                if (!rejectionReasonInput.value.trim()) {
                    alert('Silakan isi alasan penolakan.');
                    rejectionReasonInput.focus();
                    return;
                }
                if (confirm('Tolak transaksi barang masuk ini?')) {
                    rejectionReasonHidden.value = rejectionReasonInput.value;
                    rejectForm.submit();
                }
            });

            bindRemoveButtons();

            updateTotal();
        })();
    </script>