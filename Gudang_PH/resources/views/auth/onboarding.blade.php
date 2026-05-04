@extends('layouts.auth')

@section('content')
    <section class="auth-card auth-card--wide">
        <div class="auth-card__brand">
            <img src="{{ $websiteLogoUrl }}" alt="Logo Website" class="auth-card__logo">
            <div>
                <p class="auth-card__eyebrow">Aktivasi</p>
                <h1 class="auth-card__title">Aktivasi Akun Guru</h1>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('onboarding.submit') }}" class="auth-form">
            @csrf
            <label class="auth-form__field">
                <span class="filter-field__label">Email</span>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="brand-input w-full bg-slate-50" placeholder="nama@domain.com">
            </label>

            <label class="auth-form__field">
                <span class="filter-field__label">Password Baru</span>
                <input type="password" name="password" class="brand-input w-full bg-slate-50" placeholder="Minimal 8 karakter">
            </label>

            <label class="auth-form__field">
                <span class="filter-field__label">Konfirmasi Password</span>
                <input type="password" name="password_confirmation" class="brand-input w-full bg-slate-50" placeholder="Ulangi password baru">
            </label>

            <button type="submit" class="brand-btn-primary w-full">Kirim OTP Email</button>
        </form>
    </section>
@endsection
