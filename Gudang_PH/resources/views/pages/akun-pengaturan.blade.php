@extends('layouts.app')

@section('content')
    <section class="mx-auto w-full max-w-4xl space-y-6">
        <div class="brand-card">
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-slate-900">Pengaturan Akun</h2>
                <p class="mt-1 text-sm text-slate-500">Kelola informasi profil dan keamanan akun Anda.</p>
            </div>

            @if (session('success'))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('akun.pengaturan.update') }}" class="grid gap-8">
                @csrf
                @method('PUT')

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="grid gap-2">
                        <span class="filter-field__label">Username</span>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" class="brand-input w-full bg-slate-50" placeholder="Masukkan username">
                    </label>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Role</span>
                        <input type="text" value="{{ $user->roleLabel() }}" class="brand-input w-full bg-slate-100 text-slate-500" readonly>
                    </label>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="grid gap-2">
                        <span class="filter-field__label">Email</span>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="brand-input w-full bg-slate-50" placeholder="nama@domain.com">
                    </label>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="grid gap-2">
                        <span class="filter-field__label">Password Baru</span>
                        <input type="password" name="password" class="brand-input w-full bg-slate-50" placeholder="Kosongkan jika tidak diubah">
                    </label>

                    <label class="grid gap-2">
                        <span class="filter-field__label">Konfirmasi Password Baru</span>
                        <input type="password" name="password_confirmation" class="brand-input w-full bg-slate-50" placeholder="Ulangi password baru">
                    </label>
                </div>

                <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <button type="submit" class="brand-btn-primary">Simpan Perubahan</button>
                    <a href="{{ auth()->user()->isTeacher() ? route('barang-keluar') : route('dasbor') }}" class="brand-btn-secondary">Kembali</a>
                </div>
            </form>
        </div>

        <div class="brand-card">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Google Sign In</h3>
                    <p class="mt-1 text-sm text-slate-500">Hubungkan akun Google untuk login lebih cepat.</p>
                </div>

                @if ($user->google_id)
                    <span class="status-badge status-badge--approved">Terhubung</span>
                @else
                    <span class="status-badge status-badge--pending">Belum Terhubung</span>
                @endif
            </div>

            <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                @if ($googleReady)
                    @if ($user->google_id)
                        <form method="POST" action="{{ route('akun.google.putuskan') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="brand-btn-danger">Putuskan Google</button>
                        </form>
                    @else
                        <a href="{{ route('onboarding.google.redirect', ['source' => 'akun']) }}" class="brand-btn-primary">Hubungkan Google</a>
                    @endif
                @else
                    <button type="button" class="brand-btn-secondary opacity-70" disabled>Google tidak tersedia</button>
                @endif
            </div>
        </div>
    </section>
@endsection
