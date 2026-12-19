@extends('layout')

@section('title', 'Pembayaran '.$order->number)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card rounded-4 p-4 p-md-5">
            <span class="badge badge-soft mb-2">QRIS</span>
            <h1 class="h3 fw-bold text-white">Selesaikan pembayaran</h1>
            <p class="text-white-50">Pesanan <strong class="text-white">{{ $order->number }}</strong> menunggu pembayaran.</p>

            <div class="text-center border border-secondary rounded-4 p-4 my-4">
                <img src="{{ asset('images/qris-payment.jpeg') }}"
                     alt="Kode QR untuk pembayaran QRIS"
                     class="img-fluid rounded-3 border border-light"
                     style="max-width: 360px;">
                <h2 class="h6 text-white mt-3 mb-1">Scan untuk membayar</h2>
                <p class="small text-white-50 mb-0">Gunakan aplikasi e-wallet atau mobile banking yang mendukung QRIS.</p>
                <p class="small text-white-50 mt-2 mb-0">Setelah membayar, tunggu admin mengonfirmasi pembayaran Anda.</p>
            </div>

            <div class="d-flex justify-content-between align-items-center border-top border-secondary pt-4">
                <div>
                    <span class="text-white-50">Total pembayaran</span>
                    <h3 class="accent mb-0">Rp {{ number_format($order->total, 0, ',', '.') }}</h3>
                </div>
                <a class="btn btn-outline-light" href="{{ route('customer.orders') }}">Kembali ke riwayat transaksi</a>
            </div>
        </div>
    </div>
</div>
@endsection
