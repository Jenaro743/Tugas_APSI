@extends('layout')

@section('title', $section === 'orders' ? 'Riwayat transaksi | Rexel Games' : 'Keranjang | Rexel Games')

@section('content')
@if($section === 'orders')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <span class="accent fw-bold">TRANSAKSI PEMBELI</span>
            <h1 class="fw-bold text-white">Riwayat transaksi</h1>
        </div>
        <a class="btn btn-success" href="{{ route('home') }}">Belanja</a>
    </div>
    <div class="card rounded-4 p-3 mt-3">
        @forelse($orders as $order)
            <div class="d-flex justify-content-between border-bottom border-secondary py-3">
                <div>
                    <strong class="text-white">{{ $order->number }}</strong>
                    <div class="text-white-50">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->status }} · {{ $order->payment_status }}</div>
                    @if($order->delivery_at)
                        <div class="text-white-50">Pengantaran: {{ $order->delivery_at->format('d/m/Y') }} · {{ $order->delivery_time_range }} · {{ $order->delivery_address }}</div>
                    @endif
                </div>
                @if($order->payment_status === 'Lunas' || $order->payment_method === 'COD')
                    <a href="{{ route('receipt',$order) }}" class="btn btn-sm btn-outline-light align-self-center">Lihat struk</a>
                @elseif($order->payment_method === 'QRIS (DEMO)')
                    <a href="{{ route('payment',$order) }}" class="btn btn-sm btn-success align-self-center">Bayar QRIS</a>
                @else
                    <span class="badge badge-soft align-self-center">Bayar di tempat</span>
                @endif
            </div>
        @empty
            <p class="text-white-50 mb-0">Belum ada transaksi.</p>
        @endforelse
    </div>
@else
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <span class="accent fw-bold">KERANJANG PEMBELI</span>
            <h1 class="fw-bold text-white">Keranjang belanja</h1>
        </div>
        <a class="btn btn-success" href="{{ route('home') }}">Lanjut belanja</a>
    </div>
    <div class="card rounded-4 p-3 mt-3">
        <?php $cart = session('cart', []); ?>
        <?php $sum = 0; ?>
        @foreach($cart as $id=>$qty)
            <?php $product = \App\Models\Product::find($id); ?>
            @if($product)
                <?php $isAccessory = $product->platform === 'Aksesoris'; ?>
                <?php if ($isAccessory) $sum += $product->price * $qty; ?>
                <div class="d-flex align-items-center gap-3 border-bottom border-secondary py-2">
                    <div class="flex-grow-1 text-white">
                        {{ $product->name }}
                        @if($isAccessory)
                            <span class="text-white-50">· Rp {{ number_format($product->price,0,',','.') }}</span>
                            <small class="text-white-50">· Stok {{ $product->stock }}</small>
                        @else
                            <span class="badge text-bg-secondary">Informasi saja — tidak dapat dipesan</span>
                        @endif
                    </div>
                    @if($isAccessory)
                        <form method="post" action="{{ route('cart.update',$product) }}" class="d-flex gap-2">
                            @csrf @method('PATCH')
                            <input class="form-control" style="width:86px" name="quantity" type="number" min="1" max="{{ $product->stock }}" value="{{ $qty }}">
                            <button class="btn btn-sm btn-outline-light">Ubah</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('cart.remove',$product) }}">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                </div>
            @endif
        @endforeach
        @if($cart)
            <div class="text-end fw-bold fs-5 my-3 text-white">Total: Rp {{ number_format($sum,0,',','.') }}</div>
            <form method="post" action="{{ route('checkout') }}" class="row g-2">
                @csrf
                <div class="col-md-6"><input class="form-control" name="customer_name" placeholder="Nama pembeli" value="{{ old('customer_name', auth()->user()->name) }}" required></div>
                <div class="col-md-6"><input class="form-control" name="whatsapp" placeholder="Nomor WhatsApp" value="{{ old('whatsapp') }}" required></div>
                <div class="col-md-7"><textarea class="form-control" name="delivery_address" placeholder="Alamat lengkap pengantaran" rows="2" required>{{ old('delivery_address') }}</textarea></div>
                <input type="hidden" name="delivery_date" id="delivery-date" value="{{ $deliveryDateValue }}">
                <input type="hidden" name="delivery_slot" id="delivery-slot" value="{{ $deliverySlotValue }}">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center gap-3 border rounded-3 p-3">
                        <div>
                            <strong class="text-white">Estimasi sampai: <span id="delivery-summary-date"></span></strong>
                            <div class="text-white-50">Jam pengiriman: <span id="delivery-summary-slot"></span></div>
                        </div>
                        <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#deliveryModal">Atur</button>
                    </div>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Metode pembayaran</label>
                    <select class="form-select" name="payment_method" required>
                        <option value="QRIS (DEMO)">QRIS (DEMO)</option>
                        <option value="COD">Bayar di tempat (COD)</option>
                    </select>
                </div>
                <div class="col-md-4 align-self-end text-white-50">QRIS langsung lunas. Struk COD tetap dapat dicetak sebelum dan sesudah pembayaran.</div>
                <div class="col-md-3"><button class="btn btn-success w-100">Buat pesanan</button></div>
                <div class="modal fade" id="deliveryModal" tabindex="-1" aria-labelledby="deliveryModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5 text-white" id="deliveryModalLabel">Atur pengantaran</h2>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="alert alert-info py-2">Pengiriman: <strong class="text-dark" id="delivery-modal-date"></strong><br>Silakan pilih waktu pengiriman.</div>
                                <label class="form-label" for="delivery-date-picker">Pilih tanggal</label>
                                <input class="form-control mb-3" type="date" id="delivery-date-picker" min="{{ $deliveryNow->toDateString() }}" value="{{ $deliveryDateValue }}">
                                <p class="form-label">Pilih jam pengiriman</p>
                                <div class="d-grid gap-2">
                                    @foreach($deliverySlots as $slotHour)
                                        <label class="form-check border rounded-3 p-3 d-flex justify-content-between align-items-center">
                                            <span>{{ sprintf('%02d:00', $slotHour) }} - {{ sprintf('%02d:00', $slotHour + 2) }}</span>
                                            <input class="form-check-input m-0 delivery-slot-choice" type="radio" name="delivery_slot_choice" value="{{ $slotHour }}" @checked((string) $deliverySlotValue === (string) $slotHour)>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Batal</button>
                                <button type="button" class="btn btn-success" id="save-delivery">Atur waktu pengiriman</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <script>
                (() => {
                    const dateInput = document.getElementById('delivery-date-picker');
                    const dateValue = document.getElementById('delivery-date');
                    const slotValue = document.getElementById('delivery-slot');
                    const slotChoices = Array.from(document.querySelectorAll('.delivery-slot-choice'));
                    const saveButton = document.getElementById('save-delivery');
                    const dateSummary = document.getElementById('delivery-summary-date');
                    const slotSummary = document.getElementById('delivery-summary-slot');
                    const modalDateSummary = document.getElementById('delivery-modal-date');
                    const todayString = @json($deliveryNow->toDateString());
                    const currentMinutes = @json($deliveryNow->hour * 60 + $deliveryNow->minute);

                    function formatDate(value) {
                        const [year, month, day] = value.split('-').map(Number);
                        return new Intl.DateTimeFormat('id-ID', {
                            weekday: 'long',
                            day: '2-digit',
                            month: 'long',
                            year: 'numeric',
                        }).format(new Date(year, month - 1, day));
                    }

                    function updateSlotAvailability() {
                        const selectedDate = dateInput.value;
                        slotChoices.forEach((choice) => {
                            const startHour = Number(choice.value);
                            choice.disabled = selectedDate === todayString && startHour * 60 <= currentMinutes;
                            if (choice.disabled) choice.checked = false;
                        });
                        if (!slotChoices.some((choice) => choice.checked && !choice.disabled)) {
                            const firstAvailable = slotChoices.find((choice) => !choice.disabled);
                            if (firstAvailable) firstAvailable.checked = true;
                        }
                    }

                    function updateSummary() {
                        const selectedSlot = slotChoices.find((choice) => choice.checked && !choice.disabled);
                        if (!dateInput.value || !selectedSlot) return;
                        dateValue.value = dateInput.value;
                        slotValue.value = selectedSlot.value;
                        dateSummary.textContent = formatDate(dateInput.value);
                        modalDateSummary.textContent = formatDate(dateInput.value);
                        const start = Number(selectedSlot.value);
                        slotSummary.textContent = `${String(start).padStart(2, '0')}:00 - ${String(start + 2).padStart(2, '0')}:00`;
                    }

                    dateInput.addEventListener('change', () => {
                        updateSlotAvailability();
                        modalDateSummary.textContent = dateInput.value ? formatDate(dateInput.value) : '';
                    });
                    saveButton.addEventListener('click', () => {
                        updateSlotAvailability();
                        if (!dateInput.value || dateInput.value < todayString || !slotChoices.some((choice) => choice.checked && !choice.disabled)) {
                            alert('Pilih tanggal dan slot pengantaran yang masih tersedia.');
                            return;
                        }
                        updateSummary();
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('deliveryModal')).hide();
                    });

                    dateInput.value = dateValue.value;
                    updateSlotAvailability();
                    updateSummary();
                })();
            </script>
        @else
            <p class="text-white-50 mb-0">Keranjang masih kosong.</p>
        @endif
    </div>
@endif
@endsection
