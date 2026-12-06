@extends('layout')

@section('title', 'Struk '.$order->number)

@section('content')
@if($printMode)
    <style>
        @media print {
            .navbar, .footer, .receipt-actions { display: none !important; }
            body, .receipt-card { background: #fff !important; }
            .receipt-card, .receipt-card * { color: #111 !important; }
            .receipt-card { border: 0 !important; box-shadow: none !important; }
            .receipt-card .table,
            .receipt-card .table th,
            .receipt-card .table td { background: #fff !important; color: #111 !important; border-color: #adb5bd !important; }
        }
    </style>
@else
    <style>
        .print-restricted-notice { display: none; }
        @media print {
            .receipt-view-only { display: none !important; }
            .print-restricted-notice { display: block !important; }
        }
    </style>
@endif

<div class="row justify-content-center {{ $printMode ? 'receipt-printable' : 'receipt-view-only' }}">
    <div class="col-md-8">
        <div class="card receipt-card rounded-4 p-4 p-md-5">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="accent fw-bold">REXEL GAMES</div>
                    <h2 class="fw-bold">Struk pembelian</h2>
                </div>
                <span class="pill align-self-start">{{ $order->number }}</span>
            </div>
            <hr>
            <div class="row text-muted">
                <div class="col">Pembeli<br><strong class="text-white">{{ $order->customer_name }}</strong></div>
                <div class="col">WhatsApp<br><strong class="text-white">{{ $order->whatsapp }}</strong></div>
                <div class="col">Tanggal<br><strong class="text-white">{{ $order->created_at->format('d/m/Y H:i') }}</strong></div>
            </div>
            @if($order->delivery_at)
                <div class="row text-muted mt-3">
                    <div class="col-md-4">Alamat pengantaran<br><strong class="text-white">{{ $order->delivery_address }}</strong></div>
                    <div class="col-md-4">Waktu pengantaran<br><strong class="text-white">{{ $order->delivery_at->format('d/m/Y') }} · {{ $order->delivery_time_range }}</strong></div>
                </div>
            @endif
            <div class="table-responsive mt-4">
                <table class="table">
                    <thead>
                        <tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }} <small class="text-muted">{{ $item->platform }}</small></td>
                                <td>{{ $item->quantity }}</td>
                                <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="row">
                <div class="col text-muted">
                    Metode: {{ $order->payment_method }}<br>
                    Pembayaran: {{ $order->payment_status }}<br>
                    Status: {{ $order->status }}
                </div>
                <div class="col text-end">
                    <span class="text-muted">Total pembayaran</span>
                    <h3 class="accent">Rp {{ number_format($order->total, 0, ',', '.') }}</h3>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4 receipt-actions">
                @if($printMode)
                    <button onclick="window.print()" class="btn btn-success">Cetak struk</button>
                    @if($order->payment_status === 'Lunas')
                        <button type="button" class="btn btn-outline-light" id="download-receipt">Download JPG</button>
                    @endif
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-light">Kembali ke dashboard</a>
                @else
                    <a href="{{ route('home') }}" class="btn btn-outline-light">Kembali ke katalog</a>
                    @if($order->payment_status === 'Lunas')
                        <button type="button" class="btn btn-success" id="download-receipt">Download JPG</button>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@unless($printMode)
    <p class="print-restricted-notice">Struk hanya dapat dicetak oleh admin setelah pembayaran lunas.</p>
@endunless
@if($order->payment_status === 'Lunas')
    @php
        $receiptImageData = [
            'number' => $order->number,
            'customer' => $order->customer_name,
            'whatsapp' => $order->whatsapp,
            'date' => $order->created_at->format('d/m/Y H:i'),
            'address' => $order->delivery_address ?: '-',
            'delivery' => $order->delivery_at ? $order->delivery_at->format('d/m/Y').' · '.$order->delivery_time_range : '-',
            'method' => $order->payment_method,
            'paymentStatus' => $order->payment_status,
            'status' => $order->status,
            'items' => $order->items->map(static fn ($item) => [
                'name' => $item->product_name,
                'platform' => $item->platform,
                'quantity' => $item->quantity,
                'price' => 'Rp '.number_format($item->unit_price, 0, ',', '.'),
                'subtotal' => 'Rp '.number_format($item->subtotal, 0, ',', '.'),
            ])->values()->all(),
            'total' => 'Rp '.number_format($order->total, 0, ',', '.'),
        ];
    @endphp
    <script>
        (() => {
            const button = document.getElementById('download-receipt');
            if (!button) return;

            const data = @json($receiptImageData);
            const width = 1200;
            const padding = 64;
            const contentWidth = width - padding * 2;
            const measureContext = document.createElement('canvas').getContext('2d');

            function wrapText(text, font, maxWidth) {
                measureContext.font = font;
                const words = String(text || '-').trim().split(/\s+/);
                const parts = [];

                words.forEach((word) => {
                    if (measureContext.measureText(word).width <= maxWidth) {
                        parts.push(word);
                        return;
                    }

                    let part = '';
                    for (const character of word) {
                        if (part && measureContext.measureText(part + character).width > maxWidth) {
                            parts.push(part);
                            part = character;
                        } else {
                            part += character;
                        }
                    }
                    if (part) parts.push(part);
                });

                const lines = [];
                let line = '';
                parts.forEach((word) => {
                    const candidate = line ? `${line} ${word}` : word;
                    if (line && measureContext.measureText(candidate).width > maxWidth) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = candidate;
                    }
                });
                if (line) lines.push(line);
                return lines.length ? lines : ['-'];
            }

            const fields = [
                ['Pembeli', data.customer],
                ['WhatsApp', data.whatsapp],
                ['Tanggal transaksi', data.date],
                ['Alamat pengantaran', data.address],
                ['Waktu pengantaran', data.delivery],
                ['Metode pembayaran', data.method],
                ['Pembayaran', data.paymentStatus],
                ['Status pesanan', data.status],
            ].map(([label, value]) => ({
                label,
                lines: wrapText(value, '24px Arial, sans-serif', contentWidth),
            }));

            const itemRows = data.items.map((item) => {
                const lines = wrapText(`${item.name} (${item.platform})`, '22px Arial, sans-serif', 470);
                return { ...item, lines, height: Math.max(50, lines.length * 30 + 18) };
            });

            let imageHeight = 250;
            fields.forEach((field) => {
                imageHeight += 28 + field.lines.length * 32 + 18;
            });
            imageHeight += 76 + 54;
            itemRows.forEach((row) => {
                imageHeight += row.height;
            });
            imageHeight += 150;

            button.addEventListener('click', () => {
                button.disabled = true;
                button.textContent = 'Menyiapkan JPG...';

                try {
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = imageHeight;
                    const context = canvas.getContext('2d');
                    if (!context) throw new Error('Canvas tidak tersedia.');

                    context.fillStyle = '#ffffff';
                    context.fillRect(0, 0, width, imageHeight);
                    context.fillStyle = '#198754';
                    context.font = 'bold 28px Arial, sans-serif';
                    context.fillText('REXEL GAMES', padding, 76);
                    context.fillStyle = '#101828';
                    context.font = 'bold 40px Arial, sans-serif';
                    context.fillText('Struk pembelian', padding, 132);
                    context.font = '22px Arial, sans-serif';
                    context.textAlign = 'right';
                    context.fillText(data.number, width - padding, 132);
                    context.textAlign = 'left';
                    context.strokeStyle = '#d0d5dd';
                    context.lineWidth = 2;
                    context.beginPath();
                    context.moveTo(padding, 165);
                    context.lineTo(width - padding, 165);
                    context.stroke();

                    let y = 205;
                    fields.forEach((field) => {
                        context.fillStyle = '#667085';
                        context.font = 'bold 18px Arial, sans-serif';
                        context.fillText(field.label, padding, y);
                        y += 30;
                        context.fillStyle = '#101828';
                        context.font = '24px Arial, sans-serif';
                        field.lines.forEach((line) => {
                            context.fillText(line, padding, y);
                            y += 32;
                        });
                        y += 18;
                    });

                    y += 12;
                    context.fillStyle = '#e9eef5';
                    context.fillRect(padding, y, contentWidth, 54);
                    context.fillStyle = '#101828';
                    context.font = 'bold 19px Arial, sans-serif';
                    context.fillText('Produk', padding + 12, y + 34);
                    context.textAlign = 'right';
                    context.fillText('Qty', 630, y + 34);
                    context.fillText('Harga', 875, y + 34);
                    context.fillText('Subtotal', width - padding - 12, y + 34);
                    context.textAlign = 'left';
                    y += 54;

                    itemRows.forEach((row) => {
                        const textY = y + (row.height - row.lines.length * 30) / 2 + 24;
                        context.fillStyle = '#101828';
                        context.font = '22px Arial, sans-serif';
                        row.lines.forEach((line, index) => {
                            context.fillText(line, padding + 12, textY + index * 30);
                        });
                        context.font = '20px Arial, sans-serif';
                        context.textAlign = 'right';
                        context.fillText(String(row.quantity), 630, textY);
                        context.fillText(row.price, 875, textY);
                        context.fillText(row.subtotal, width - padding - 12, textY);
                        context.textAlign = 'left';
                        y += row.height;
                        context.strokeStyle = '#eaecf0';
                        context.beginPath();
                        context.moveTo(padding, y);
                        context.lineTo(width - padding, y);
                        context.stroke();
                    });

                    y += 44;
                    context.fillStyle = '#667085';
                    context.font = 'bold 20px Arial, sans-serif';
                    context.textAlign = 'right';
                    context.fillText('Total pembayaran', width - padding, y);
                    y += 48;
                    context.fillStyle = '#198754';
                    context.font = 'bold 34px Arial, sans-serif';
                    context.fillText(data.total, width - padding, y);

                    canvas.toBlob((blob) => {
                        button.disabled = false;
                        button.textContent = 'Download JPG';
                        if (!blob) {
                            alert('Gambar struk gagal dibuat. Silakan coba lagi.');
                            return;
                        }

                        const url = URL.createObjectURL(blob);
                        const link = document.createElement('a');
                        const safeNumber = data.number.replace(/[^a-z0-9_-]/gi, '-');
                        link.href = url;
                        link.download = `struk-${safeNumber}.jpg`;
                        link.style.display = 'none';
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                        setTimeout(() => URL.revokeObjectURL(url), 1000);
                    }, 'image/jpeg', 0.95);
                } catch (error) {
                    button.disabled = false;
                    button.textContent = 'Download JPG';
                    alert(`Gambar struk gagal dibuat: ${error.message}`);
                }
            });
        })();
    </script>
@endif
@endsection
