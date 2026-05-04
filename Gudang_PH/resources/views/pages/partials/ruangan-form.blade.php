<div class="brand-card {{ $wrapperClass ?? '' }}">
    <div class="mb-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Tambah Ruangan</h2>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.akun.index', ['open_form' => 1]) }}" class="brand-btn-secondary">Tambah Akun</a>
            @if (!($isInline ?? false))
                <a href="{{ route('ruangan') }}" class="brand-btn-secondary">Kembali</a>
            @endif
        </div>
    </div>

    <form action="{{ route('ruangan.simpan') }}" method="POST" class="grid gap-6">
        @csrf

        <div class="grid gap-6 md:grid-cols-2">
            <label class="flex flex-col gap-[6px] md:col-span-2">
                <span class="filter-field__label">Nama Ruangan</span>
                <input type="text" name="nama_ruangan" value="{{ old('nama_ruangan') }}" class="brand-input w-full bg-slate-50" placeholder="Contoh: Lab Komputer / Kelas 10" required>
                @error('nama_ruangan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>

            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label">Tipe Ruangan</span>
                <select name="tipe_ruangan" class="brand-input w-full bg-slate-50" required>
                    <option value="" disabled {{ old('tipe_ruangan') ? '' : 'selected' }}>Pilih tipe...</option>
                    @foreach ($tipeOptions as $value => $label)
                        <option value="{{ $value }}" {{ old('tipe_ruangan') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('tipe_ruangan')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>

            <label class="flex flex-col gap-[6px]">
                <span class="filter-field__label">Wali / PIC</span>
                <input type="text"
                       name="pic_user_name_display"
                       id="pic_user_name_display"
                       list="pic_user_id_list"
                       class="brand-input w-full bg-slate-50"
                       placeholder="Belum dipilih"
                       value="{{ old('pic_user_id') ? ($picList->firstWhere('id', old('pic_user_id')) ? $picList->firstWhere('id', old('pic_user_id'))->username : '') : '' }}">
                <input type="hidden" name="pic_user_id" id="pic_user_id_hidden" value="{{ old('pic_user_id') }}">
                <datalist id="pic_user_id_list">
                    <option value="">Belum dipilih</option>
                    @foreach ($picList as $pic)
                        <option value="{{ $pic->username }}" data-id="{{ $pic->id }}">{{ $pic->username }} — {{ $pic->roleLabel() }}</option>
                    @endforeach
                </datalist>
                @error('pic_user_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const picDisplayNameInput = document.getElementById('pic_user_name_display');
                    const picHiddenInput = document.getElementById('pic_user_id_hidden');
                    const picDatalist = document.getElementById('pic_user_id_list');

                    const updateHiddenId = () => {
                        let selectedId = '';
                        const inputValue = picDisplayNameInput.value;

                        if (inputValue === '' || inputValue === 'Belum dipilih') {
                            picHiddenInput.value = '';
                            return;
                        }

                        // Try to find an exact match in the datalist
                        for (const option of picDatalist.options) {
                            if (option.value === inputValue) {
                                selectedId = option.getAttribute('data-id');
                                break;
                            }
                        }
                        picHiddenInput.value = selectedId;
                    };

                    picDisplayNameInput.addEventListener('input', updateHiddenId);
                    picDisplayNameInput.addEventListener('change', updateHiddenId);

                    // Initialize the hidden input if a value is pre-filled on page load
                    if (picDisplayNameInput.value && !picHiddenInput.value) {
                         // This condition handles cases where old('pic_user_id') populates the display input
                         // but the hidden input isn't automatically set with the corresponding ID.
                        updateHiddenId();
                    }
                });
            </script>

            <label class="flex flex-col gap-[6px] md:col-span-2">
                <span class="filter-field__label">Tanggal</span>
                <input type="text" name="tanggal" value="{{ old('tanggal', now()->timezone(config('app.timezone'))->format('Y-m-d H:i')) }}" class="brand-input w-full bg-slate-50" placeholder="YYYY-MM-DD HH:MM" required>
                @error('tanggal')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-4">
            <button type="submit" class="brand-btn-primary">Simpan Ruangan</button>
        </div>
    </form>
</div>
