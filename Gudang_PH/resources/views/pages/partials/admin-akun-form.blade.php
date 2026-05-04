<div class="brand-card {{ $wrapperClass ?? '' }}">
    <div class="mb-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Tambah Akun Baru</h2>
        <div class="flex items-center gap-2">
            <a href="{{ route('ruangan', ['open_form' => 1]) }}" class="brand-btn-secondary">Tambah Ruangan</a>
            @if (!($isInline ?? false))
                <a href="{{ route('admin.akun.index') }}" class="brand-btn-secondary">Kembali</a>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.akun.simpan') }}" method="POST" class="space-y-6">
        @csrf

        <div class="grid gap-6">
            <div class="grid gap-6 md:grid-cols-2">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Username</span>
                    <input
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        class="brand-input w-full bg-slate-50"
                        placeholder="Masukkan username..."
                        required
                        autofocus
                    >
                </label>

                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Role</span>
                    <select name="role" class="brand-input w-full bg-slate-50" required>
                        <option value="" disabled {{ old('role') ? '' : 'selected' }}>Pilih Role...</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->slug }}" {{ old('role') === $role->slug ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="grid gap-6 md:grid-cols-1">
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Ruangan <span class="normal-case text-slate-400">(opsional)</span></span>
                    <input type="text"
                           name="ruangan_name_display"
                           id="ruangan_name_display"
                           list="ruangan_id_list"
                           class="brand-input w-full bg-slate-50"
                           placeholder="Belum dipilih"
                           value="{{ old('ruangan_id') ? (($ruanganList ?? collect())->firstWhere('id', old('ruangan_id')) ? ($ruanganList ?? collect())->firstWhere('id', old('ruangan_id'))->nama_ruangan : '') : '' }}">
                    <input type="hidden" name="ruangan_id" id="ruangan_id_hidden" value="{{ old('ruangan_id') }}">
                    <datalist id="ruangan_id_list">
                        <option value="">Belum dipilih</option>
                        @foreach (($ruanganList ?? collect()) as $ruangan)
                            <option value="{{ $ruangan->nama_ruangan }}" data-id="{{ $ruangan->id }}">{{ $ruangan->nama_ruangan }}</option>
                        @endforeach
                    </datalist>
                </label>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const ruanganDisplayNameInput = document.getElementById('ruangan_name_display');
                        const ruanganHiddenInput = document.getElementById('ruangan_id_hidden');
                        const ruanganDatalist = document.getElementById('ruangan_id_list');

                        const updateHiddenId = () => {
                            let selectedId = '';
                            const inputValue = ruanganDisplayNameInput.value;

                            if (inputValue === '' || inputValue === 'Belum dipilih') {
                                ruanganHiddenInput.value = '';
                                return;
                            }

                            for (const option of ruanganDatalist.options) {
                                if (option.value === inputValue) {
                                    selectedId = option.getAttribute('data-id');
                                    break;
                                }
                            }
                            ruanganHiddenInput.value = selectedId;
                        };

                        ruanganDisplayNameInput.addEventListener('input', updateHiddenId);
                        ruanganDisplayNameInput.addEventListener('change', updateHiddenId);

                        if (ruanganDisplayNameInput.value && !ruanganHiddenInput.value) {
                            updateHiddenId();
                        }
                    });
                </script>            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-4">
            <button type="submit" class="brand-btn-primary">Simpan Akun</button>
        </div>
    </form>
</div>
