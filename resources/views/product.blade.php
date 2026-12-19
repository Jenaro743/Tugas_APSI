@extends('layout')

@section('title', $product->name.' | Rexel Games')

@section('content')
<div class="row g-4">
    <div class="col-md-6">
        @php
            $fallbackImage = $product->platform === 'Aksesoris'
                ? 'images/products/accessory.svg'
                : 'images/products/'.strtolower($product->platform).'.svg';
            $storedImage = $product->image && !str_starts_with($product->image, 'images/')
                ? public_path('storage/'.$product->image)
                : null;
            $detailImageUrl = $storedImage && is_file($storedImage)
                ? asset('storage/'.$product->image)
                : asset($product->image && str_starts_with($product->image, 'images/') ? $product->image : $fallbackImage);
        @endphp
        <img class="w-100 rounded-4" style="height:420px;object-fit:contain;background:#172033" src="{{ $detailImageUrl }}" alt="{{ $product->name }}">
    </div>
    <div class="col-md-6 align-self-center">
        <span class="badge badge-soft">Platform {{ $product->platform }} · Tema {{ $product->category }}</span>
        <h1 class="display-5 fw-bold mt-3">{{ $product->name }}</h1>
        <p class="text-muted">{{ $product->description ?: 'Pilihan Rexel Games.' }}</p>
        <h3 class="accent">{{ $product->price ? 'Rp '.number_format($product->price, 0, ',', '.') : 'Harga belum diatur' }}</h3>
        @if($product->platform === 'Aksesoris' || (in_array($product->platform, ['PS3', 'PS4'], true) && strcasecmp(trim($product->category), 'Konsol') === 0))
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
