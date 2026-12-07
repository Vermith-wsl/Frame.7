@extends('frame07.layout')

@section('title', 'FRAME.07 // Reservasi Booth')

@section('content')
<section class="hero">
    <h1>FRAME.07 PHOTOBOOTH STUDIO</h1>
    <p>Multi-cabang Y2K Chrome &amp; Crimson • Anti-Bentrok Jadwal • LDR Surprise Gift</p>
</section>

<section class="card">
    <h2>Filter Cabang</h2>
    <div class="branch-filter">
        <a href="{{ route('home') }}" class="btn {{ is_null($selectedBranchId) ? 'btn-active' : '' }}">Semua Cabang</a>
        @foreach ($branches as $branch)
            <a href="{{ route('home', ['branch_id' => $branch->id]) }}"
               class="btn {{ $selectedBranchId === $branch->id ? 'btn-active' : '' }}">
                {{ $branch->city }} — {{ $branch->name }}
            </a>
        @endforeach
    </div>
</section>

<section class="card">
    <h2>Katalog Booth Tersedia</h2>
    <div class="grid">
        @foreach ($studios as $studio)
            <div class="booth-card">
                <div class="booth-code">{{ $studio->code }} • {{ $studio->branch->city ?? '' }}</div>
                <h3>{{ $studio->theme_name }}</h3>
                <p>{{ $studio->vibe_desc }}</p>
                <div class="booth-meta">
                    <span>Max {{ $studio->capacity }} org • {{ $studio->duration_minutes }} mnt</span>
                    <strong>Rp {{ number_format($studio->base_price, 0, ',', '.') }}</strong>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="card">
    <h2>Form Reservasi</h2>
    <form action="{{ route('bookings.store') }}" method="POST" class="form-grid">
        @csrf

        <div class="form-group">
            <label for="customer_name">Nama Pemesan</label>
            <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required>
        </div>

        <div class="form-group">
            <label for="customer_phone">No. WhatsApp / HP</label>
            <input type="text" id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" required>
        </div>

        <div class="form-group">
            <label for="studio_id">Pilih Booth</label>
            <select id="studio_id" name="studio_id" required>
                <option value="">-- Pilih Booth --</option>
                @foreach ($studios as $studio)
                    <option value="{{ $studio->id }}" {{ old('studio_id') == $studio->id ? 'selected' : '' }}>
                        [{{ $studio->branch->city ?? '' }}] {{ $studio->code }} - {{ $studio->theme_name }} (Rp {{ number_format($studio->base_price, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="package_label">Paket Sesi</label>
            <select id="package_label" name="package_label" required>
                @foreach ($packages as $label => $price)
                    <option value="{{ $label }}" {{ old('package_label') == $label ? 'selected' : '' }}>
                        {{ $label }} (+Rp {{ number_format($price, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="session_date">Tanggal Sesi</label>
            <input type="date" id="session_date" name="session_date" value="{{ old('session_date', date('Y-m-d')) }}" required>
        </div>

        <div class="form-group">
            <label for="session_slot">Slot Jam (Anti-Bentrok)</label>
            <select id="session_slot" name="session_slot" required>
                @foreach ($slots as $slot)
                    <option value="{{ $slot }}" {{ old('session_slot') == $slot ? 'selected' : '' }}>
                        {{ $slot }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group full-width">
            <label>Add-On Tambahan</label>
            <div class="addons-list">
                @foreach ($addons as $addon)
                    <div class="addon-item">
                        <span>{{ $addon->name }} <strong>(Rp {{ number_format($addon->price, 0, ',', '.') }})</strong></span>
                        <input type="number" name="addon_qty[{{ $addon->id }}]" min="0" max="10"
                               value="{{ old('addon_qty.' . $addon->id, 0) }}" class="qty-input">
                    </div>
                @endforeach
            </div>
        </div>

        <div class="form-group full-width ldr-box">
            <label class="checkbox-label">
                <input type="checkbox" name="is_ldr_gift" value="1" {{ old('is_ldr_gift') ? 'checked' : '' }}>
                Aktifkan Mode LDR Surprise Gift
            </label>
            <div class="form-grid mt-2">
                <div class="form-group">
                    <label for="recipient_name">Nama Penerima Kejutan</label>
                    <input type="text" id="recipient_name" name="recipient_name" value="{{ old('recipient_name') }}">
                </div>
                <div class="form-group">
                    <label for="surprise_message">Pesan Kejutan</label>
                    <input type="text" id="surprise_message" name="surprise_message" value="{{ old('surprise_message') }}">
                </div>
            </div>
        </div>

        <div class="form-group full-width">
            <button type="submit" class="btn btn-primary">Buat Reservasi &amp; Dapatkan E-Ticket</button>
        </div>
    </form>
</section>
@endsection