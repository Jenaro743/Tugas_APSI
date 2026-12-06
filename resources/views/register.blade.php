@extends('layout')

@section('title', 'Register | Rexel Games')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-7 col-lg-6">
        <div class="card rounded-4 p-4">
            <span class="accent fw-bold">AKUN PEMBELI</span>
            <h1 class="h3 fw-bold mt-2">Belum punya akun?</h1>
            <p class="text-muted">Daftar di sini untuk membuat akun customer.</p>
            <form method="post" action="{{ route('customer.register') }}">
                @csrf
                <label class="form-label mt-2">Nama</label>
                <input class="form-control" name="name" autocomplete="name" required value="{{ old('name') }}">
                <label class="form-label mt-3">Email</label>
                <input class="form-control" name="email" type="email" autocomplete="email" required value="{{ old('email') }}">
                <label class="form-label mt-3">Password (minimal 8 karakter)</label>
                <input class="form-control" name="password" type="password" autocomplete="new-password" required>
                <label class="form-label mt-3">Ulangi password</label>
                <input class="form-control" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="btn btn-outline-light w-100 mt-4">Daftar sebagai pembeli</button>
            </form>
            <a class="text-white-50 small mt-3 text-center" href="{{ route('login') }}">Kembali ke login</a>
        </div>
    </div>
</div>
@endsection
