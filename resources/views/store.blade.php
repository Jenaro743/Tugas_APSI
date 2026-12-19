@extends('layout')

@section('title', 'Katalog | Rexel Games')

@section('content')
<section class="hero mb-5">
    <span class="pill">AKSESORIS PS · PLAYSTATION</span>
    <h1 class="display-5 fw-bold mt-3 text-white">Aksesoris dan<br><span class="accent">PlayStation.</span></h1>
    <p class="text-white-50 fs-5 mt-3">Temukan aksesoris pilihan dan konsol PlayStation yang tersedia.</p>
    <a class="btn btn-success btn-lg mt-3 me-2" href="#accessories">Belanja aksesoris</a>
    <a class="btn btn-outline-light btn-lg mt-3" href="#consoles">Lihat PlayStation</a>
</section>

<form class="row g-2 mb-5">
    <div class="col-md-10"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari aksesoris berdasarkan nama atau kategori..."></div>
    <div class="col-md-2"><button class="btn btn-success w-100">Cari aksesoris</button></div>
</form>

<section class="mb-5" id="accessories">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <div class="accent small fw-bold">PERLENGKAPAN & SPAREPART PS</div>
            <h2 class="fw-bold mb-0 text-white">Katalog Aksesoris</h2>
        </div>
        <span class="text-white-50">{{ $accessories->total() }} item</span>
    </div>
    <div class="row g-3">
        @forelse($accessories as $product)
            <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                <div class="card h-100 rounded-4 overflow-hidden">
                    @php
                        $storedImage = $product->image && !str_starts_with($product->image, 'images/')
                            ? public_path('storage/'.$product->image)
                            : null;
                        $imageUrl = $storedImage && is_file($storedImage)
                            ? asset('storage/'.$product->image)
                            : asset('images/products/accessory.svg');
                    @endphp
                    <img class="w-100 product-img" src="{{ $imageUrl }}" alt="{{ $product->name }}">
                    <div class="card-body d-flex flex-column">
                        <div>
                            <span class="badge badge-soft">Aksesoris PS</span>
                            <span class="text-white-50 small ms-2">{{ $product->category }}</span>
                        </div>
                        <h5 class="mt-2 fw-bold text-white">{{ $product->name }}</h5>
                        <p class="text-white-50 small">{{ Str::limit($product->description ?: 'Pilihan Rexel Games.', 70) }}</p>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between mb-3">
                                <strong class="accent">Rp {{ number_format($product->price, 0, ',', '.') }}</strong>
                                <small class="text-white-50">Stok {{ $product->stock }}</small>
                            </div>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-light flex-fill" href="{{ route('product', $product) }}">Detail</a>
                                @if($product->price > 0 && $product->stock > 0 && auth()->check() && auth()->user()->role === 'customer')
                                    <form method="post" action="{{ route('cart.add', $product) }}" class="flex-fill">
                                        @csrf
                                        <button class="btn btn-sm btn-success w-100">+ Keranjang</button>
                                    </form>
                                @elseif($product->price > 0 && $product->stock > 0)
                                    <a class="btn btn-sm btn-success flex-fill" href="{{ route('login') }}">Masuk sebagai pembeli</a>
                                @else
                                    <button class="btn btn-sm btn-secondary flex-fill" disabled>Tidak tersedia</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col"><div class="card p-5 text-center text-white-50">Belum ada aksesoris yang cocok dengan pencarian.</div></div>
        @endforelse
    </div>
    @if($accessories->hasPages())
        <div class="mt-4">{{ $accessories->withQueryString()->links() }}</div>
    @endif
</section>

<section class="mb-5" id="consoles">
    <div class="mb-3">
        <div class="accent small fw-bold">PS3 & PS4</div>
        <h2 class="fw-bold mb-0 text-white">Katalog PlayStation</h2>
        <p class="text-white-50 mt-2 mb-0">Pilih konsol PlayStation untuk dimasukkan ke keranjang.</p>
    </div>
    <div class="row g-3">
        @forelse($consoles as $console)
            <div class="col-12 col-sm-6">
                <div class="card rounded-4 p-4 h-100">
                    @php
                        $storedConsoleImage = $console->image && !str_starts_with($console->image, 'images/')
                            ? public_path('storage/'.$console->image)
                            : null;
                        $consoleImageUrl = $storedConsoleImage && is_file($storedConsoleImage)
                            ? asset('storage/'.$console->image)
                            : asset($console->image && str_starts_with($console->image, 'images/') ? $console->image : 'images/products/'.strtolower($console->platform).'.svg');
                    @endphp
                    <img class="w-100 rounded-3 mb-3 product-img" style="height:210px" src="{{ $consoleImageUrl }}" alt="{{ $console->name }}">
                    <div class="d-flex justify-content-between">
                        <span class="badge badge-soft">{{ $console->platform }}</span>
                    </div>
                    <h3 class="mt-3 text-white">{{ $console->name }}</h3>
                    <p class="text-white-50">{{ $console->description }}</p>
                    <div class="d-flex justify-content-between align-items-center mt-auto mb-3">
                        <strong class="accent">Rp {{ number_format($console->price, 0, ',', '.') }}</strong>
                        <small class="text-white-50">Stok {{ $console->stock }}</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-light flex-fill" href="{{ route('product', $console) }}">Detail</a>
                        @if($console->price > 0 && $console->stock > 0 && auth()->check() && auth()->user()->role === 'customer')
                            <form method="post" action="{{ route('cart.add', $console) }}" class="flex-fill">
                                @csrf
                                <button class="btn btn-sm btn-success w-100">+ Keranjang</button>
                            </form>
                        @elseif($console->price > 0 && $console->stock > 0)
                            <a class="btn btn-sm btn-success flex-fill" href="{{ route('login') }}">Masuk sebagai pembeli</a>
                        @else
                            <button class="btn btn-sm btn-secondary flex-fill" disabled>Tidak tersedia</button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col"><div class="card p-5 text-center text-white-50">Belum ada PlayStation yang tersedia.</div></div>
        @endforelse
    </div>
</section>
@endsection
