@extends('layout')

@section('title', 'Buat password baru | Rexel Games')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-6 col-lg-5">
        <div class="card rounded-4 p-4">
            <span class="accent fw-bold">RESET PASSWORD</span>
            <h1 class="h3 fw-bold mt-2">Buat password baru</h1>
            <form method="post" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label class="form-label mt-2">Email</label>
                <input class="form-control" name="email" type="email" autocomplete="email" value="{{ old('email', $email) }}" required>
                <label class="form-label mt-3">Password baru</label>
                <input class="form-control" name="password" type="password" autocomplete="new-password" required>
                <label class="form-label mt-3">Masukkan kembali password baru</label>
                <input class="form-control" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="btn btn-success w-100 mt-4">Simpan password baru</button>
            </form>
        </div>
    </div>
</div>
@endsection
