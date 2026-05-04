@extends('layouts.app')

@section('content')
    <section class="grid gap-6">


        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="text-xl font-bold text-slate-900">Pengaturan Website</h2>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('admin.website-settings.export.docx') }}" class="brand-btn-secondary">Export Hak Akses DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('admin.website-settings.export.pdf') }}" class="brand-btn-secondary">Export Hak Akses PDF</a>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid gap-6 md:grid-cols-2">
            <div class="brand-card">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Identitas Sistem</h3>
                </div>

                <form method="POST" action="{{ route('admin.website-settings.identity.update') }}" class="mt-6 grid gap-4">
                    @csrf

                    <label class="grid gap-2">
                        <span class="filter-field__label">Nama Sistem</span>
                        <input type="text" name="system_name" value="{{ old('system_name', $setting->system_name ?: 'Gudang PH') }}" class="brand-input w-full bg-slate-50">
                    </label>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Nama Sekolah / Unit</span>
                        <input type="text" name="school_name" value="{{ old('school_name', $setting->school_name ?: 'Sekolah Permata Harapan') }}" class="brand-input w-full bg-slate-50">
                    </label>

                    <div class="flex justify-end">
                        <button type="submit" class="brand-btn-primary">Simpan Identitas</button>
                    </div>
                </form>
            </div>

            <div class="brand-card">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Logo Sistem</h3>
                </div>

                <form method="POST" action="{{ route('admin.website-settings.logo.update') }}" enctype="multipart/form-data" class="mt-6 grid gap-6">
                    @csrf

                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6">
                        <span class="mb-3 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Preview Logo Saat Ini</span>
                        <div class="flex items-center justify-center rounded-2xl bg-white p-6 ring-1 ring-slate-200" style="min-height: 220px;">
                            <img src="{{ $logoUrl }}" alt="Logo sistem saat ini" class="w-auto object-contain" style="max-height: 160px;">
                        </div>
                    </div>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Upload Logo Baru</span>
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="brand-input w-full bg-slate-50" style="height: auto; padding: 0.65rem 0.75rem;">
                        <span class="text-xs text-slate-500">Format: JPG, JPEG, PNG, WebP. Maksimal 2 MB.</span>
                    </label>

                    <div class="flex justify-end">
                        <button type="submit" class="brand-btn-primary">Simpan Logo</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="grid items-start gap-6 md:grid-cols-2">


            <div class="brand-card">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Fitur Sistem</h3>
                </div>

                <form method="POST" action="{{ route('admin.website-settings.features.update') }}" class="mt-6 grid gap-4">
                    @csrf

                    <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">AI Chat</div>
                            <div class="text-xs text-slate-500">Tampilkan tombol dan fitur chat AI inventaris.</div>
                        </div>
                        <input type="checkbox" name="ai_chat_enabled" value="1" {{ old('ai_chat_enabled', $setting->ai_chat_enabled) ? 'checked' : '' }}>
                    </label>

                    <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Google Login</div>
                            <div class="text-xs text-slate-500">Aktifkan login dan hubungkan akun Google.</div>
                        </div>
                        <input type="checkbox" name="google_login_enabled" value="1" {{ old('google_login_enabled', $setting->google_login_enabled) ? 'checked' : '' }}>
                    </label>

                    <label class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Login dengan OTP</div>
                            <div class="text-xs text-slate-500">Aktifkan tombol dan alur login OTP.</div>
                        </div>
                        <input type="checkbox" name="otp_login_enabled" value="1" {{ old('otp_login_enabled', $setting->otp_login_enabled ?? true) ? 'checked' : '' }}>
                    </label>

                    <div class="flex justify-end">
                        <button type="submit" class="brand-btn-primary">Simpan Fitur</button>
                    </div>
                </form>
            </div>

            <div class="brand-card self-start">
                <div class="flex flex-col items-center justify-center gap-4 text-center">
                    <h3 class="text-lg font-semibold text-slate-900">Backup Database</h3>

                    <div class="flex justify-center">
                        <a href="{{ route('admin.database.backup') }}" class="brand-btn-secondary">Backup Database</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="brand-card">
            @php
                $showRoleCreatePanel = $errors->has('name');
            @endphp
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-semibold text-slate-900">Hak Akses per Role</h3>
                </div>
                <button type="button" class="brand-btn-primary" data-toggle-target="#role-create-panel" data-toggle-open-text="Tutup Form Role" data-toggle-closed-text="Tambah Role" aria-expanded="{{ $showRoleCreatePanel ? 'true' : 'false' }}" aria-controls="role-create-panel">
                    {{ $showRoleCreatePanel ? 'Tutup Form Role' : 'Tambah Role' }}
                </button>
            </div>

            <div id="role-create-panel" class="mt-6 rounded-xl brand-card-soft-accent p-6 {{ $showRoleCreatePanel ? '' : 'hidden' }}" data-toggle-panel>
                <form method="POST" action="{{ route('admin.website-settings.roles.create') }}" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto]">
                    @csrf

                    <label class="grid gap-2">
                        <span class="filter-field__label">Nama Role</span>
                        <input type="text" name="name" value="{{ old('name') }}" class="brand-input w-full bg-white" placeholder="Contoh: Staff Gudang">
                    </label>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="brand-btn-primary w-full lg:w-auto">Simpan Role</button>
                    </div>
                </form>

                @if ($roleList->isNotEmpty())
                    <div class="mt-6 pt-4 border-t border-orange-100">
                        <h4 class="text-sm font-semibold text-slate-700 mb-3">Roles Tersedia:</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($roleList as $role)
                                <div class="flex items-center gap-2 rounded-full border border-orange-200 bg-white px-4 py-2 text-sm text-orange-700 shadow-sm">
                                    <span>{{ $role->name }}</span>
                                    @if ($role->slug !== 'admin')
                                        <form method="POST" action="{{ route('admin.website-settings.roles.delete', $role->id) }}" onsubmit="return confirm('{{ $role->akun_count > 0 ? 'Ada akun yang menggunakan role ini. Menghapus role ini akan menghapus akun mereka juga. Lanjutkan?' : 'Hapus role ini?' }}');" class="m-0 flex items-center">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-orange-50 text-sm font-semibold leading-none text-red-500 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-200" aria-label="Hapus role {{ $role->name }}">
                                                ×
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.website-settings.permissions.update') }}" class="mt-6 grid gap-5">
                @csrf

                <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-700">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Hak Akses</th>
                                @foreach ($roles as $roleKey => $roleLabel)
                                    <th class="px-4 py-3 text-center font-semibold">{{ $roleLabel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($permissions as $permissionKey => $permission)
                                <tr class="border-t border-slate-100">
                                    <td class="px-4 py-3 font-medium text-slate-800">{{ $permission['label'] }}</td>
                                    @foreach ($roles as $roleKey => $roleLabel)
                                        @php
                                            $checked = $permissionMatrix[$roleKey][$permissionKey] ?? false;
                                            $locked = $roleKey === 'admin' || \App\Support\SystemPermissionRegistry::isLocked($roleKey, $permissionKey);
                                        @endphp
                                        <td class="px-4 py-3 text-center">
                                            <input
                                                type="checkbox"
                                                name="permissions[{{ $roleKey }}][]"
                                                value="{{ $permissionKey }}"
                                                {{ $checked ? 'checked' : '' }}
                                                {{ $locked ? 'disabled' : '' }}
                                            >
                                            @if ($locked)
                                                <input type="hidden" name="permissions[{{ $roleKey }}][]" value="{{ $permissionKey }}">
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="brand-btn-primary">Simpan Hak Akses</button>
                </div>
            </form>
        </div>
    </section>
@endsection


