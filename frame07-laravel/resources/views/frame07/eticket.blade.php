@extends('frame07.layout')

@section('title', 'FRAME.07 // E-Ticket')

@section('content')
<section class="card">
    <h2>Cek E-Ticket</h2>
    <form action="{{ route('eticket.show') }}" method="GET" class="inline-form">
        <input type="text" name="code" value="{{ $searchCode }}" placeholder="Masukkan Kode Booking (cth: F07-XXXXXX)" required>
        <button type="submit" class="btn btn-primary">Cari Tiket</button>
    </form>
</section>

@if ($searchCode !== '' && !$booking)
    <div class="alert alert-error">Kode booking <strong>{{ $searchCode }}</strong> tidak ditemukan.</div>
@endif

@if ($booking)
    <section class="card ticket-card">
        <div class="ticket-header">
            <div>
                <div class="booth-code">KODE BOOKING</div>
                <h2>{{ $booking->booking_code }}</h2>
            </div>
            <span class="status-badge status-{{ $booking->status }}">{{ strtoupper($booking->status) }}</span>
        </div>

        <p><strong>Pemesan:</strong> {{ $booking->customer_name }} ({{ $booking->customer_phone }})</p>
        <p><strong>Cabang &amp; Booth:</strong> {{ $booking->studio->branch->name ?? '' }} — {{ $booking->studio->code }} ({{ $booking->studio->theme_name }})</p>
        <p><strong>Jadwal:</strong> {{ $booking->session_date->format('Y-m-d') }} • Jam {{ $booking->session_slot }}</p>
        <p><strong>Paket:</strong> {{ $booking->package_label }} (Rp {{ number_format($booking->package_price, 0, ',', '.') }})</p>

        @if ($booking->addons->isNotEmpty())
            <p><strong>Add-On:</strong>
                @foreach ($booking->addons as $addon)
                    {{ $addon->name }} (x{{ $addon->pivot->qty }}){{ !$loop->last ? ', ' : '' }}
                @endforeach
            </p>
        @endif

        <p><strong>Total Bayar:</strong> Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>

        @if ($booking->is_ldr_gift)
            <div class="ldr-box mt-2">
                <strong>LDR Surprise Gift</strong>
                <p>Untuk: {{ $booking->recipient_name ?: '-' }}</p>
                <p>Pesan: {{ $booking->surprise_message ?: '-' }}</p>
            </div>
        @endif

        @if ($booking->payment_proof)
            <div class="mt-3">
                <strong>Bukti Pembayaran Terunggah:</strong><br>
                <img src="{{ asset('storage/' . $booking->payment_proof) }}" alt="Bukti Bayar" class="proof-img">
            </div>
        @endif

        <form action="{{ route('eticket.proof', ['code' => $booking->booking_code]) }}" method="POST" enctype="multipart/form-data" class="mt-3">
            @csrf
            <label for="payment_proof">Upload / Ganti Bukti Pembayaran</label>
            <input type="file" id="payment_proof" name="payment_proof" accept="image/*" required>
            <button type="submit" class="btn btn-primary mt-2">Upload Bukti</button>
        </form>

        @if ($booking->photo_gallery_url)
            <div class="mt-3">
                <strong>Link Galeri Foto:</strong>
                <a href="{{ $booking->photo_gallery_url }}" target="_blank" rel="noopener">{{ $booking->photo_gallery_url }}</a>
            </div>
        @endif
    </section>
@endif
@endsection