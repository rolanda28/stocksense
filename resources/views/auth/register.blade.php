@extends('layouts.auth')
@section('title', 'Registrasi')

@section('content')
    <h4 class="fw-bold mb-1">Buat akun</h4>
    <p class="text-muted mb-4">Anda akan mendapat saldo virtual untuk belajar bertransaksi tanpa risiko.</p>

    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="name" class="form-label">Nama</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name">
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password <small class="text-muted">(min. 8 karakter)</small></label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Konfirmasi password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-ss w-100 py-2">Daftar</button>
    </form>

    <p class="text-center mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
