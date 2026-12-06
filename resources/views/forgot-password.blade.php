@extends('layout')

@section('title', 'Lupa password | Rexel Games')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-6 col-lg-5">
        <div class="card rounded-4 p-4">
            <span class="accent fw-bold">RESET PASSWORD</span>
            <h1 class="h3 fw-bold mt-2">Lupa password?</h1>
            <p class="text-muted">Masukkan email akun terdaftar untuk menerima tautan reset password.</p>
            <form method="post" action="{{ route('password.email') }}">
                @csrf
                <label class="form-label mt-2">Email</label>
                <input class="form-control" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required>
                <button class="btn btn-success w-100 mt-4">Kirim tautan reset</button>
            </form>
            <a class="text-white-50 mt-3 text-center" href="{{ route('login') }}">Kembali ke Login</a>
        </div>
    </div>
</div>
@endsection
