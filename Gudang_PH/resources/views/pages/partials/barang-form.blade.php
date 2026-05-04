<section>
    <div class="brand-card {{ $wrapperClass ?? 'mx-auto w-full max-w-3xl' }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Tambah Barang</h2>
            </div>
        </div>

        <form action="{{ route('barang.simpan') }}" method="POST" class="mt-6 grid gap-4">
            @csrf

            <div class="grid gap-2">
                <label for="kategori_nama" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Kategori</label>
                <div class="relative">
                    <input id="kategori_nama" name="kategori_nama" type="text" list="daftar-kategori" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('kategori_nama', $kategoriTerpilih ?? '') }}" placeholder="Ketik nama kategori...">
                </div>
                <datalist id="daftar-kategori">
                    @foreach ($kategori as $item)
                        <option value="{{ $item->nama_kategori }}"></option>
                    @endforeach
                </datalist>
                @error('kategori_nama')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="nama_barang" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Nama Barang</label>
                <div class="relative">
                    <input id="nama_barang" name="nama_barang" type="text" class="brand-input w-full bg-slate-50 pr-4 focus:outline-none focus:ring-2" value="{{ old('nama_barang') }}" placeholder="Contoh: Kabel Power 1.5m">
                </div>
                @error('nama_barang')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="tanggal" class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Tanggal</label>
                <input id="tanggal" name="tanggal" type="text" class="brand-input w-full bg-slate-50 focus:outline-none focus:ring-2" value="{{ old('tanggal', now(config('app.timezone'))->format('Y-m-d H:i')) }}" placeholder="YYYY-MM-DD HH:MM">
                @error('tanggal')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-2 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-4">
                <button type="submit" class="brand-btn-primary">Simpan Barang</button>
                @if (!($isInline ?? false))
                    <a href="{{ route('barang') }}" class="brand-btn-secondary">Batal</a>
                @endif
                <button type="submit" name="aksi_lanjut" value="tambah_stok" class="brand-btn-continue ml-auto">Simpan + Tambah Stok</button>
            </div>
        </form>
    </div>
</section>
