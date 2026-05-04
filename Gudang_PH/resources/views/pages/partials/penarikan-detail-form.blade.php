@php
    $isInline = $isInline ?? false;
    $wrapperClass = $wrapperClass ?? 'grid gap-6 xl:grid-cols-3';
    $isManager = auth()->user()->isManager() || auth()->user()->isAdmin();
    $statusLabel = match ($transaksi->status) {
        'pending' => 'Pending',
        'rejected' => 'Ditolak',
        default => 'Disetujui',
    };
@endphp

<section class="{{ $wrapperClass }}">
        @if ($canEdit)
            <form method="POST" action="{{ route('barang-keluar.update', $transaksi->id) }}" class="contents">
                @csrf
                @method('PUT')
        @endif
            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-1' : 'xl:col-span-1' }}">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#e87722]">
                            {{ $isManager ? 'Barang Keluar' : 'Permintaan' }}
                        </div>
                        <h2 class="mt-3 text-lg font-semibold text-slate-900">Detail Barang Keluar</h2>
                    </div>
                    <span class="status-badge status-badge--{{ $transaksi->status }}">{{ $statusLabel }}</span>
                </div>

                <div class="mt-6 grid gap-4">
                    <div class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                        <div class="grid gap-3 text-sm text-slate-600">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Pengaju</p>
                                <p class="mt-1 font-medium text-slate-900">{{ $transaksi->requester?->username ?? '-' }}</p>
                            </div>
                            @if ($transaksi->reviewer)
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Ditinjau Oleh</p>
                                    <p class="mt-1 font-medium text-slate-900">{{ $transaksi->reviewer->username }}</p>
                                </div>
                            @endif
                            @if ($transaksi->reviewed_at)
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Waktu Tinjau</p>
                                    <p class="mt-1 font-medium text-slate-900">{{ $transaksi->reviewed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                                </div>
                            @endif
                            @if ($transaksi->rejection_reason)
                                <div class="border-l-4 border-red-300 pl-3">
                                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-500">Alasan Penolakan</p>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $transaksi->rejection_reason }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <label for="tanggal_penarikan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                        <input id="tanggal_penarikan" name="tanggal_penarikan" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_penarikan', optional($transaksi->tanggal_penarikan)->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM" {{ $canEdit ? '' : 'readonly' }}>
                        @error('tanggal_penarikan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="ruangan_name_display_detail" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ruangan</label>
                        @if ($canEdit)
                            <input type="hidden" name="ruangan_id" id="ruangan_id_hidden_detail" value="{{ old('ruangan_id', $transaksi->ruangan_id ?? $userRuangan?->id ?? '') }}">
                            <input id="ruangan_name_display_detail" name="ruangan_name_display" type="text" list="daftar-ruangan-penarikan-detail" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" placeholder="Belum dipilih" value="{{ $ruanganNameTerpilih ?? '' }}" autocomplete="off">
                            <datalist id="daftar-ruangan-penarikan-detail">
                                <option value="">Belum dipilih</option>
                                @foreach (($ruanganList ?? collect()) as $ruangan)
                                    <option value="{{ $ruangan->nama_ruangan }}" data-id="{{ $ruangan->id }}">{{ $ruangan->nama_ruangan }} @if($ruangan->pic) — PIC: {{ $ruangan->pic->username }} @endif</option>
                                @endforeach
                            </datalist>
                        @else
                            <input type="hidden" name="ruangan_id" value="{{ old('ruangan_id', $transaksi->ruangan_id ?? $userRuangan?->id ?? '') }}">
                            <input type="text" class="brand-input w-full bg-slate-50" value="{{ $transaksi->ruangan?->nama_ruangan ?? $userRuangan?->nama_ruangan ?? '-' }}" readonly>
                        @endif
                        @error('ruangan_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-2">
                        <label for="ulasan" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Ulasan</label>
                        <div class="relative">
                            <textarea id="ulasan" name="ulasan" class="min-h-[102px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis ulasan barang keluar..." {{ $canEdit ? '' : 'readonly' }}>{{ old('ulasan', $transaksi->ulasan) }}</textarea>

                        </div>
                        @error('ulasan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if ($canEdit || $canDelete)
                    <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                        @if ($canEdit)
                            <button type="submit" class="brand-btn-primary">Update</button>
                        @endif
                        @if (! $isInline)
                            <a href="{{ route('barang-keluar') }}" class="brand-btn-secondary">Kembali</a>
                        @endif
                        @if ($canDelete)
                            <button type="button" class="brand-btn-danger" data-delete-modal-open>Hapus</button>
                        @endif
                    </div>
                @endif

                @if ($canReview && ! $canEdit)
                    <div class="mt-6 border-t border-gray-100 pt-4">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tinjau Permintaan</p>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('barang-keluar.setujui', $transaksi->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="brand-btn-primary">Setujui</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('barang-keluar.tolak', $transaksi->id) }}" class="mt-3 grid gap-3">
                            @csrf
                            @method('PATCH')
                            <label class="grid gap-2">
                                <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Alasan Penolakan</span>
                                <textarea name="rejection_reason" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis alasan penolakan...">{{ old('rejection_reason') }}</textarea>
                            </label>
                            @error('rejection_reason')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            <button type="submit" class="brand-btn-danger justify-self-start">Tolak</button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent xl:col-span-2' : 'xl:col-span-2' }}">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 class="mt-3 text-lg font-semibold text-slate-900">Daftar Barang</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if (auth()->user()->hasPermission('export.docx'))
                            <a href="{{ route('barang-keluar.detail.export.docx', $transaksi->id) }}" class="table-action table-action--neutral" title="Export DOCX">DOCX</a>
                        @endif
                        @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                            <a href="{{ route('barang-keluar.detail.export.pdf', $transaksi->id) }}" class="table-action table-action--neutral" title="Export PDF">PDF</a>
                        @endif
                        @if ($canEdit)
                            <button type="button" class="brand-btn-primary whitespace-nowrap" data-add-item>+ Tambah Barang</button>
                        @endif
                    </div>                </div>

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
                        <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-5" data-item-row>
                            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_96px_128px_96px_auto] lg:items-end">
                                <label class="flex flex-col gap-[6px]">
                                    <span class="filter-field__label">Cari Barang</span>
                                    <div class="relative">
                                        <input id="barang-keluar-item-{{ $index }}" name="items[{{ $index }}][barang_nama]" type="text" data-rich-autocomplete="daftar-barang-keluar" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" class="brand-input w-full bg-white pr-4" value="{{ old('items.' . $index . '.barang_nama', $item['barang_nama'] ?? '') }}" placeholder="Ketik nama barang..." {{ $canEdit ? '' : 'readonly' }}>
                                    </div>
                                    <input type="hidden" name="items[{{ $index }}][barang_id]" value="{{ $item['barang_id'] ?? '' }}">
                                </label>

                                <label class="flex flex-col gap-[6px]">
                                    <span class="filter-field__label whitespace-nowrap">Baik</span>
                                    <input type="number" name="items[{{ $index }}][qty_baik]" class="brand-input w-full bg-white" value="{{ $item['qty_baik'] ?? 0 }}" min="0" {{ $canEdit ? '' : 'readonly' }}>
                                </label>

                                <label class="flex flex-col gap-[6px]">
                                    <span class="filter-field__label whitespace-nowrap">Kurang Baik</span>
                                    <input type="number" name="items[{{ $index }}][qty_kurang_baik]" class="brand-input w-full bg-white" value="{{ $item['qty_kurang_baik'] ?? 0 }}" min="0" {{ $canEdit ? '' : 'readonly' }}>
                                </label>

                                <label class="flex flex-col gap-[6px]">
                                    <span class="filter-field__label whitespace-nowrap">Rusak</span>
                                    <input type="number" name="items[{{ $index }}][qty_rusak]" class="brand-input w-full bg-white" value="{{ $item['qty_rusak'] ?? 0 }}" min="0" {{ $canEdit ? '' : 'readonly' }}>
                                </label>

                                @if ($canEdit)
                                    <button type="button" class="table-action table-action--danger" data-remove-item>Hapus</button>
                                @endif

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
        @if ($canEdit)
            </form>
        @endif
    </section>

    @if ($canReview && $canEdit)
        <section class="mt-6">
            <div class="brand-card {{ $isInline ? 'brand-card-soft-accent' : '' }}">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Tinjau Permintaan</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('barang-keluar.setujui', $transaksi->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="brand-btn-primary">Setujui</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('barang-keluar.tolak', $transaksi->id) }}" class="mt-4 grid gap-3">
                    @csrf
                    @method('PATCH')
                    <label class="grid gap-2">
                        <span class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Alasan Penolakan</span>
                        <textarea name="rejection_reason" class="min-h-[96px] w-full rounded-lg border border-gray-200 bg-slate-50 px-4 py-3 text-sm text-gray-700 placeholder:text-gray-400 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-400" placeholder="Tulis alasan penolakan...">{{ old('rejection_reason') }}</textarea>
                    </label>
                    @error('rejection_reason')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <button type="submit" class="brand-btn-danger justify-self-start">Tolak</button>
                </form>
            </div>
        </section>
    @endif

    @if ($canDelete)
        <div id="barang-keluar-delete-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
            <div class="absolute inset-0 bg-slate-900/40" data-delete-modal-close></div>
            <div class="relative flex min-h-screen items-center justify-center p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-500">Hapus Barang Keluar</p>
                        <h3 class="mt-2 text-lg font-semibold text-slate-900">Pilih cara hapus</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Kalau stok dikembalikan, jumlah stok barang akan ditambah lagi. Kalau tidak, data dihapus tetapi stok sekarang tetap seperti saat ini.</p>
                    </div>

                    <div class="mt-6 grid gap-3">
                        <form method="POST" action="{{ route('barang-keluar.hapus', $transaksi->id) }}" class="grid gap-2">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="restore_stock" value="1">
                            <button type="submit" class="brand-btn-danger w-full justify-center">Hapus + Kembalikan Stok</button>
                            <p class="text-xs text-slate-500">Gunakan ini kalau transaksi ingin dibatalkan dan stok harus balik.</p>
                        </form>

                        <form method="POST" action="{{ route('barang-keluar.hapus', $transaksi->id) }}" class="grid gap-2">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="restore_stock" value="0">
                            <button type="submit" class="brand-btn-secondary w-full justify-center">Hapus Saja</button>
                            <p class="text-xs text-slate-500">Gunakan ini kalau data ingin dibersihkan tanpa mengubah stok saat ini.</p>
                        </form>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="button" class="brand-btn-secondary" data-delete-modal-close>Batal</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($canEdit)
        <template id="penarikan-item-template">
            <div class="rounded-2xl border border-dashed border-orange-200 bg-orange-50/40 p-5" data-item-row>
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
    @endif

    <script>
        (() => {
            const ruanganInput = document.getElementById('ruangan_name_display_detail');
            const ruanganHidden = document.getElementById('ruangan_id_hidden_detail');
            const ruanganDatalist = document.getElementById('daftar-ruangan-penarikan-detail');
            const deleteModal = document.getElementById('barang-keluar-delete-modal');

            if (ruanganInput && ruanganHidden && ruanganDatalist) {
                const syncRuanganHidden = () => {
                    const value = ruanganInput.value.trim();

                    if (value === '' || value.toLowerCase() === 'belum dipilih') {
                        ruanganHidden.value = '';
                        return;
                    }

                    const option = Array.from(ruanganDatalist.options).find((item) => item.value === value);
                    ruanganHidden.value = option?.dataset.id ?? '';
                };

                ruanganInput.addEventListener('input', syncRuanganHidden);
                ruanganInput.addEventListener('change', syncRuanganHidden);
                syncRuanganHidden();
            }
            const deleteOpenButton = document.querySelector('[data-delete-modal-open]');
            const deleteCloseButtons = document.querySelectorAll('[data-delete-modal-close]');
            const wrapper = document.querySelector('[data-items-wrapper]');
            const addButton = document.querySelector('[data-add-item]');
            const template = document.getElementById('penarikan-item-template');
            const totalItems = document.querySelector('[data-total-items]');

            if (deleteModal && deleteOpenButton) {
                deleteOpenButton.addEventListener('click', function () {
                    deleteModal.classList.remove('hidden');
                    deleteModal.setAttribute('aria-hidden', 'false');
                });

                deleteCloseButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        deleteModal.classList.add('hidden');
                        deleteModal.setAttribute('aria-hidden', 'true');
                    });
                });
            }

            if (!wrapper || !addButton || !template || !totalItems) {
                return;
            }

            const updateTotal = () => {
                totalItems.textContent = wrapper.querySelectorAll('[data-item-row]').length;
            };

            let nextIndex = Array.from(wrapper.querySelectorAll('[name^="items["]')).reduce((max, field) => {
                const match = field.name.match(/^items\[(\d+)\]/);
                return match ? Math.max(max, Number(match[1])) : max;
            }, -1) + 1;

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
                const index = nextIndex++;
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
