@extends('layouts.app')
@section('title', 'Profil Pengguna')

@section('content')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card ss-card">
            <div class="card-header">Data akun</div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}" novalidate>
                    @csrf @method('PUT')
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama</label>
                        <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="{{ $user->email }}" disabled>
                    </div>
                    <hr>
                    <p class="text-muted small">Isi bagian ini hanya jika ingin mengganti password.</p>
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Password saat ini</label>
                        <input id="current_password" name="current_password" type="password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password baru</label>
                            <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label">Konfirmasi</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
                        </div>
                    </div>
                    <button class="btn btn-ss" type="submit">Simpan perubahan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card ss-card">
            <div class="card-header">Ringkasan simulasi</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-7">Saldo awal virtual</dt><dd class="col-5 text-end">{{ \App\Support\Fmt::rp($portfolio->initial_balance) }}</dd>
                    <dt class="col-7">Saldo kas saat ini</dt><dd class="col-5 text-end">{{ \App\Support\Fmt::rp($portfolio->cash_balance) }}</dd>
                    <dt class="col-7">Saham di watchlist</dt><dd class="col-5 text-end">{{ $watchCount }}</dd>
                    <dt class="col-7">Jumlah transaksi simulasi</dt><dd class="col-5 text-end">{{ $txCount }}</dd>
                    <dt class="col-7">Terdaftar sejak</dt><dd class="col-5 text-end">{{ $user->created_at?->format('d/m/Y') }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
