@extends('layout')

@section('title', $product->name.' | Rexel Games')

@section('content')
<div class="row g-4">
    <div class="col-md-6">
        <img class="w-100 rounded-4" src="{{ $product->image ? asset('storage/'.$product->image) : 'https://placehold.co/800x600/172033/9cff57?text='.urlencode($product->platform) }}" alt="{{ $product->name }}">
    </div>
    <div class="col-md-6 align-self-center">
        <span class="badge badge-soft">Platform {{ $product->platform }} · Tema {{ $product->category }}</span>
        <h1 class="display-5 fw-bold mt-3">{{ $product->name }}</h1>
        <p class="text-muted">{{ $product->description ?: 'Pilihan Rexel Games.' }}</p>
        <h3 class="accent">{{ $product->platform === 'Jasa' ? 'Tanpa harga' : ($product->price ? 'Rp '.number_format($product->price, 0, ',', '.') : 'Harga belum diatur') }}</h3>
        @if($product->platform === 'Aksesoris')
            <p>Stok tersedia: {{ $product->stock }}</p>
            @if($product->price > 0 && $product->stock > 0 && auth()->check() && auth()->user()->role === 'customer')
                <form method="post" action="{{ route('cart.add', $product) }}">
                    @csrf
                    <button class="btn btn-success btn-lg">Tambah ke keranjang</button>
                </form>
            @elseif($product->price > 0 && $product->stock > 0)
                <a class="btn btn-success btn-lg" href="{{ route('login') }}">Masuk sebagai pembeli untuk membeli</a>
            @else
                <span class="badge text-bg-secondary">Tidak tersedia untuk dipesan</span>
            @endif
        @else
            <p class="text-white-50">Informasi saja — produk ini tidak dapat dipesan.</p>
        @endif
    </div>
</div>
@endsection
