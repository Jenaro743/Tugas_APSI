@extends('layout')

@section('title', 'Katalog | Rexel Games')

@section('content')
<section class="hero mb-5">
    <span class="pill">AKSESORIS PS · INFORMASI GAME PS3 & PS4</span>
    <h1 class="display-5 fw-bold mt-3 text-white">Aksesoris PlayStation<br><span class="accent">dan informasi game.</span></h1>
    <p class="text-white-50 fs-5 mt-3">Pesan aksesoris pilihan dan lihat daftar game beserta harga serta temanya.</p>
    <a class="btn btn-success btn-lg mt-3 me-2" href="#accessories">Belanja aksesoris</a>
    <a class="btn btn-outline-light btn-lg mt-3" href="#games">Lihat informasi game</a>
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
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card h-100 rounded-4 overflow-hidden">
                    <img class="w-100 product-img" src="{{ $product->image ? asset('storage/'.$product->image) : 'https://placehold.co/600x400/172033/9cff57?text='.urlencode($product->platform) }}" alt="{{ $product->name }}">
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

<section class="mb-5" id="games">
    <div class="mb-3">
        <div class="accent small fw-bold">PS3 & PS4</div>
        <h2 class="fw-bold mb-0 text-white">Informasi Game</h2>
        <p class="text-white-50 mt-2 mb-0">Daftar berikut hanya untuk informasi. Game tidak dapat dipesan.</p>
    </div>
    <form class="row g-2 mb-3">
        <div class="col-md-10"><input class="form-control" name="game_q" value="{{ request('game_q') }}" placeholder="Cari nama game, tema, atau platform..."></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Cari game</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle text-white">
            <thead><tr><th>Nama game</th><th>Platform</th><th>Tema</th><th>Harga</th></tr></thead>
            <tbody>
                @forelse($games as $game)
                    <tr>
                        <td>{{ $game->name }}</td>
                        <td>{{ $game->platform }}</td>
                        <td>{{ $game->category }}</td>
                        <td>{{ $game->price > 0 ? 'Rp '.number_format($game->price, 0, ',', '.') : 'Harga belum diatur' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-white-50 py-4">Belum ada informasi game yang cocok dengan pencarian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
