@extends('layouts.app')

@section('content')
    <section class="mx-auto grid max-w-3xl gap-5">
        <div class="brand-card">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Detail Akun</h2>
                </div>
                <a href="{{ route('admin.akun.index') }}" class="brand-btn-secondary">Kembali</a>
            </div>

            @if (session('success'))
                <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ $errors->first() }}</div>
            @endif

            <div class="mt-6 grid gap-5">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Akun</p>
                            <h3 class="mt-1 text-xl font-semibold text-slate-900">{{ $akun->username }}</h3>
                            <p class="mt-1 text-sm text-slate-500">Role {{ $akun->roleLabel() }}</p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                                {{ $akun->google_id ? 'Google Terhubung' : 'Google Belum Terhubung' }}
                            </span>
                            <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $akun->needsOnboarding() ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                {{ $akun->needsOnboarding() ? 'Perlu Aktivasi' : 'Sudah Aktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <dl class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Username</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->username }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Role</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->roleLabel() }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ str_ends_with((string) $akun->email, '@pending.local') ? '-' : $akun->email }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor Telepon / WhatsApp</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->phone_whatsapp ?: '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ruangan</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ $akun->ruangan?->nama_ruangan ?? '-' }}</dd>
                        @if ($akun->ruangan?->tipe_ruangan)
                            <p class="mt-1 text-sm text-slate-500">{{ $akun->ruangan->tipeLabel() }}</p>
                        @else
                            <p class="mt-1 text-sm text-slate-500">Satu user hanya punya satu ruangan. User ini juga menjadi wali / PIC ruangan itu.</p>
                        @endif
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status Aktivasi</dt>
                        <dd class="mt-1 font-medium {{ $akun->needsOnboarding() ? 'text-amber-700' : 'text-emerald-700' }}">{{ $akun->needsOnboarding() ? 'Belum selesai aktivasi' : 'Aktif' }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dibuat</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ optional($akun->created_at)->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="brand-card">
            <h3 class="text-base font-semibold text-slate-900">Ubah Ruangan Akun</h3>
            <p class="mt-1 text-sm text-slate-500">Sekarang konsepnya disederhanakan: satu user hanya punya satu ruangan. Ruangan itu sekaligus menjadi ruangan wali / PIC user tersebut.</p>

            <form method="POST" action="{{ route('admin.akun.ruangan.update', $akun->id) }}" class="mt-5 grid gap-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                @csrf
                @method('PATCH')
                <label class="flex flex-col gap-[6px]">
                    <span class="filter-field__label">Pilih Ruangan</span>
                    <select name="ruangan_id" class="brand-input w-full bg-slate-50">
                        <option value="">Belum dipilih</option>
                        @foreach (($ruanganList ?? collect()) as $ruangan)
                            <option value="{{ $ruangan->id }}" {{ (string) old('ruangan_id', $akun->ruangan_id) === (string) $ruangan->id ? 'selected' : '' }}>{{ $ruangan->nama_ruangan }}</option>
                        @endforeach
                    </select>
                </label>

                <button type="submit" class="brand-btn-primary">Simpan Ruangan</button>
            </form>
        </div>

        <div class="brand-card">
            <h3 class="text-base font-semibold text-slate-900">Reset Credential</h3>
            <p class="mt-1 text-sm text-slate-500">Reset akan mempertahankan username dan role. Password baru menjadi <strong>password</strong>, email direset, lalu koneksi Google dihapus.</p>

            <div class="mt-5 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('admin.akun.reset', $akun->id) }}" onsubmit="return confirm('Reset credential akun ini?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="brand-btn-primary">Reset Credential</button>
                </form>

                <form method="POST" action="{{ route('admin.akun.hapus', $akun->id) }}" onsubmit="return confirm('Hapus akun ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="brand-btn-danger">Hapus Akun</button>
                </form>
            </div>
        </div>
    </section>
@endsection
