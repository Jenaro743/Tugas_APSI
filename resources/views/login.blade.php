@extends('layout')

@section('title', 'Login | Rexel Games')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-7 col-lg-6">
        <div class="text-center mb-4">
            <span class="accent fw-bold">LOGIN</span>
            <h1 class="fw-bold mt-2">Masuk ke Rexel Games</h1>
            <p class="text-muted">Gunakan satu formulir untuk masuk sebagai pembeli atau admin.</p>
        </div>
        <div class="card rounded-4 p-4">
            <h2 class="h4 fw-bold">Masuk</h2>
            <p class="text-muted">Pembeli gunakan email. Admin dapat menggunakan ID atau email.</p>
            <form method="post" action="{{ route('login.post') }}">
                @csrf
                <label class="form-label mt-2">ID admin atau email</label>
                <input class="form-control" name="identifier" autocomplete="username" required value="{{ old('identifier') }}">
                <label class="form-label mt-3">Password</label>
                <input class="form-control" name="password" type="password" autocomplete="current-password" required>
                <div class="d-flex justify-content-between mt-2">
                    <a class="text-white-50 small" href="{{ route('customer.register.form') }}">Register</a>
                    <a class="text-white-50 small" href="{{ route('password.request') }}">Lupa password?</a>
                </div>
                <button class="btn btn-success w-100 mt-4">Masuk</button>
            </form>

            <div class="border-top border-secondary mt-4 pt-3">
                <h3 class="h6 fw-bold">Akun demo admin</h3>
                <div class="small text-muted">
                    <div><strong class="text-white">Admin</strong> · ID: <code>ADMIN001</code> · Email: <code>admin@rexel.local</code><br>Password: <code>RexelAdmin123!</code></div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
