@extends('layouts.app')

@section('content')
    <section class="brand-card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Manajemen Akun</h2>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (auth()->user()->hasPermission('export.docx'))
                    <a href="{{ route('admin.akun.export.docx', request()->query()) }}" class="brand-btn-secondary">Export DOCX</a>
                @endif
                @if ($pdfExportEnabled && auth()->user()->hasPermission('export.pdf'))
                    <a href="{{ route('admin.akun.export.pdf', request()->query()) }}" class="brand-btn-secondary">Export PDF</a>
                @endif
                @php($hasAdminAkunFormErrors = request()->boolean('open_form') || $errors->has('username') || $errors->has('role') || $errors->has('ruangan_id'))
                <button type="button" class="brand-btn-primary" data-toggle-target="#admin-akun-form-inline" data-toggle-open-text="Tutup Form Akun" data-toggle-closed-text="Tambah Akun" aria-expanded="{{ $hasAdminAkunFormErrors ? 'true' : 'false' }}" aria-controls="admin-akun-form-inline">Tambah Akun</button>
            </div>
        </div>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
        @endif

        <div id="admin-akun-form-inline" class="mt-6 {{ $hasAdminAkunFormErrors ? '' : 'hidden' }}" data-toggle-panel>
            @include('pages.partials.admin-akun-form', [
                'wrapperClass' => 'w-full max-w-none brand-card-soft-accent',
                'isInline' => true,
            ])
        </div>

        <form method="GET" action="{{ route('admin.akun.index') }}" class="mt-6 filter-panel p-8" data-auto-filter-target="#admin-akun-table-area">
            <div class="grid gap-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Username</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-akun-username-search" type="text" name="username" value="{{ request('username') }}" list="daftar-rekomendasi-admin-akun-username" class="filter-search__input" placeholder="Cari username...">
                        </div>
                    </label>

                    <label class="flex flex-col gap-[6px]">
                        <span class="filter-field__label">Email</span>
                        <div class="filter-search">
                            <svg class="filter-search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="M20 20l-3.5-3.5"></path>
                            </svg>
                            <input id="admin-akun-email-search" type="text" name="email" value="{{ request('email') }}" list="daftar-rekomendasi-admin-akun-email" class="filter-search__input" placeholder="Cari email...">
                        </div>
                    </label>
                </div>

                <datalist id="daftar-rekomendasi-admin-akun-username">
                    @foreach ($daftarUsername as $username)
                        <option value="{{ $username }}"></option>
                    @endforeach
                </datalist>

                <datalist id="daftar-rekomendasi-admin-akun-email">
                    @foreach ($daftarEmail as $email)
                        <option value="{{ $email }}"></option>
                    @endforeach
                </datalist>

                <div class="flex flex-col gap-3 w-full">
                    <span class="filter-field__label">Role</span>
                    <div class="grid gap-4 md:grid-cols-3 w-full text-sm text-slate-700">
                        @foreach ($roles as $role)
                            <label class="inline-flex items-center gap-3 leading-6 rounded-xl border border-gray-200 bg-white px-4 py-3 w-full shadow-sm">
                                <input type="checkbox" name="role[]" value="{{ $role->slug }}" class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-200" {{ ($roleDipilih ?? collect())->contains($role->slug) ? 'checked' : '' }}>
                                <span>{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="w-full border-t border-gray-200 pt-4" style="display:flex; gap:1rem; align-items:flex-end;">
                    <label class="flex flex-col gap-[6px]" style="flex:1;">
                        <span class="filter-field__label">Mulai</span>
                        <input type="date" name="mulai" value="{{ request('mulai') }}" class="brand-input w-full bg-white">
                    </label>
                    <label class="flex flex-col gap-[6px]" style="flex:1;">
                        <span class="filter-field__label">Selesai</span>
                        <input type="date" name="selesai" value="{{ request('selesai') }}" class="brand-input w-full bg-white">
                    </label>
                    <div class="flex items-end" style="margin-left:auto;">
                        <div class="flex items-center gap-2 whitespace-nowrap">
                            <a href="{{ route('admin.akun.index') }}" class="brand-btn-reset">Reset</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div id="admin-akun-table-area" class="mt-6">
            <div class="brand-table-wrap">
            <table class="brand-table">
                <thead class="brand-thead">
                    <tr>
                        <th>No</th>
                        <th>Dibuat</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($akunList as $akun)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap text-slate-500">{{ optional($akun->created_at)->format('d/m/Y H:i') }}</td>
                            <td class="font-medium text-slate-900">{{ $akun->username }}</td>
                            <td>{{ str_ends_with((string) $akun->email, '@pending.local') ? '-' : $akun->email }}</td>
                            <td>{{ $akun->roleLabel() }}</td>
                            <td>
                                <a href="{{ route('admin.akun.detail', $akun->id) }}" class="table-action table-action--primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada akun.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </section>
@endsection
