@extends('frame07.layout')

@section('title', 'FRAME.07 // Galeri Hasil Sesi')

@section('content')
<section class="card">
    <h2>Galeri Foto Hasil Sesi</h2>
    @if ($items->isEmpty())
        <p>Belum ada galeri foto yang dipublikasikan.</p>
    @else
        <div class="grid">
            @foreach ($items as $item)
                <div class="booth-card">
                    <div class="booth-code">{{ $item->booking_code }} • {{ $item->studio->branch->city ?? '' }}</div>
                    <h3>{{ $item->customer_name }}</h3>
                    <p>Booth: {{ $item->studio->theme_name ?? '-' }} ({{ $item->session_date->format('Y-m-d') }})</p>
                    <a href="{{ $item->photo_gallery_url }}" target="_blank" rel="noopener" class="btn btn-primary">Buka Galeri Foto</a>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection