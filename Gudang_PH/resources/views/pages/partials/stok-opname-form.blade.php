@php
    $isInline = $isInline ?? false;
    $wrapperClass = trim('brand-card ' . ($wrapperClass ?? 'w-full max-w-4xl'));
@endphp

<section class="flex justify-center">
    <form method="POST" action="{{ route('stok-opname.simpan') }}" class="flex w-full justify-center">
        @csrf
        <div class="{{ $wrapperClass }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">Form Stok Opname</h2>
                </div>
            </div>

            <div class="mt-6 grid gap-4">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Tanggal</span>
                    <input name="tanggal_stok_opname" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal_stok_opname', now()->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                    @error('tanggal_stok_opname')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </label>

                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Cari Barang</span>
                    <div class="relative">
                        <input
                            id="stok-opname-barang-nama"
                            type="text"
                            list="daftar-barang-stok-opname"
                            autocomplete="off"
                            autocorrect="off"
                            autocapitalize="off"
                            spellcheck="false"
                            class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2"
                            value="{{ old('barang_nama', $barangTerpilih?->nama_barang ?? '') }}"
                            placeholder="Ketik nama barang..."
                        >
                    </div>
                    <input id="stok-opname-barang-id" name="barang_id" type="hidden" value="{{ old('barang_id', $barangTerpilih?->id) }}">
                    <datalist id="daftar-barang-stok-opname">
                        @foreach ($barangList as $barang)
                            <option 
                                value="{{ $barang->nama_barang }}" 
                                data-barang-id="{{ $barang->id }}"
                                data-stok-baik="{{ $barang->stok_baik }}"
                                data-stok-kurang-baik="{{ $barang->stok_kurang_baik }}"
                                data-stok-rusak="{{ $barang->stok_rusak }}"
                            ></option>
                        @endforeach
                    </datalist>
                    @error('barang_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </label>

                <div class="rounded-2xl border border-dashed border-[#f3e0d0] bg-[#fff8f2] px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#e87722]">Stok Saat Ini</p>
                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-[#f1dfcf]">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Baik</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900" id="preview-stok-baik">{{ $barangTerpilih?->stok_baik ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-[#f1dfcf]">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kurang Baik</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900" id="preview-stok-kurang-baik">{{ $barangTerpilih?->stok_kurang_baik ?? 0 }}</p>
                        </div>
                        <div class="rounded-xl bg-white px-4 py-3 ring-1 ring-[#f1dfcf]">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Rusak</p>
                            <p class="mt-2 text-lg font-semibold text-slate-900" id="preview-stok-rusak">{{ $barangTerpilih?->stok_rusak ?? 0 }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Dari Kondisi</span>
                        <select name="dari_kondisi" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2">
                            <option value="baik" {{ old('dari_kondisi') === 'baik' ? 'selected' : '' }}>Baik</option>
                            <option value="kurang_baik" {{ old('dari_kondisi') === 'kurang_baik' ? 'selected' : '' }}>Kurang Baik</option>
                            <option value="rusak" {{ old('dari_kondisi') === 'rusak' ? 'selected' : '' }}>Rusak</option>
                        </select>
                        @error('dari_kondisi')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Ke Kondisi</span>
                        <select name="ke_kondisi" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2">
                            <option value="kurang_baik" {{ old('ke_kondisi') === 'kurang_baik' ? 'selected' : '' }}>Kurang Baik</option>
                            <option value="baik" {{ old('ke_kondisi') === 'baik' ? 'selected' : '' }}>Baik</option>
                            <option value="rusak" {{ old('ke_kondisi') === 'rusak' ? 'selected' : '' }}>Rusak</option>
                        </select>
                        @error('ke_kondisi')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </label>
                </div>

                <div class="grid gap-4">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Qty Pindah</span>
                        <input name="qty" type="number" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" placeholder="0" value="{{ old('qty') }}">
                        @error('qty')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </label>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                <button type="submit" class="brand-btn-primary">Simpan</button>
                @if ($isInline)
                    <a href="{{ route('stok-opname', array_merge(request()->except(['barang_preview', 'form']), ['open_form' => 1])) }}" class="brand-btn-reset">Reset</a>
                @else
                    <a href="{{ route('stok-opname.tambah') }}" class="brand-btn-reset">Reset</a>
                    <a href="{{ route('stok-opname') }}" class="brand-btn-secondary">Batal</a>
                @endif
            </div>
        </div>
    </form>
</section>

<script>
    (() => {
        const namaInput = document.getElementById('stok-opname-barang-nama');
        const barangIdInput = document.getElementById('stok-opname-barang-id');
        const datalist = document.getElementById('daftar-barang-stok-opname');
        
        const previewBaik = document.getElementById('preview-stok-baik');
        const previewKurangBaik = document.getElementById('preview-stok-kurang-baik');
        const previewRusak = document.getElementById('preview-stok-rusak');

        if (!namaInput || !barangIdInput || !datalist) {
            return;
        }

        function pilihBarangDariNama() {
            const pilihan = Array.from(datalist.options).find(function (option) {
                return option.value === namaInput.value;
            });

            const barangId = pilihan?.getAttribute('data-barang-id') || '';
            barangIdInput.value = barangId;

            // Update preview elements instantly without reload
            if (pilihan) {
                if (previewBaik) previewBaik.textContent = pilihan.getAttribute('data-stok-baik');
                if (previewKurangBaik) previewKurangBaik.textContent = pilihan.getAttribute('data-stok-kurang-baik');
                if (previewRusak) previewRusak.textContent = pilihan.getAttribute('data-stok-rusak');
            } else {
                if (previewBaik) previewBaik.textContent = '0';
                if (previewKurangBaik) previewKurangBaik.textContent = '0';
                if (previewRusak) previewRusak.textContent = '0';
            }
        }

        // Listen for input to match datalist selection
        namaInput.addEventListener('input', pilihBarangDariNama);
        namaInput.addEventListener('change', pilihBarangDariNama);
    })();
</script>
