<?php
require_once __DIR__ . '/../config/db.php';

$code = trim($_GET['code'] ?? '');
$booking = null;
$items = [];

if ($code !== '') {
    $stmt = $pdo->prepare("
        SELECT b.*, s.theme_name, s.code AS studio_code, br.city, br.name AS branch_name, br.address, u.name AS customer_name
        FROM bookings b
        JOIN studios s ON s.id = b.studio_id
        JOIN branches br ON br.id = s.branch_id
        JOIN users u ON u.id = b.user_id
        WHERE b.booking_code = :code
    ");
    $stmt->execute([':code' => $code]);
    $booking = $stmt->fetch();

    if ($booking) {
        $stItems = $pdo->prepare("
            SELECT ba.*, a.name AS addon_name
            FROM booking_addons ba
            JOIN addons a ON a.id = ba.addon_id
            WHERE ba.booking_id = :bid
        ");
        $stItems->execute([':bid' => $booking['id']]);
        $items = $stItems->fetchAll();
    }
}

$qrPayload = $booking ? $booking['booking_code'] : '';
$qrImageUrl = $booking
    ? 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qrPayload)
    : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>E-Ticket FRAME.07</title>
  <link rel="stylesheet" href="../assets/y2k-chrome.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1 class="brand-title">FRAME.07</h1>
      <div class="brand-sub">Surprise E-Ticket &amp; QR Pass</div>
    </div>
    <div class="nav-links">
      <a href="index.php">Booking Booth</a>
      <a href="upload_proof.php?code=<?= e($code) ?>">Upload Bukti</a>
      <a href="../admin/checkin.php?code=<?= e($code) ?>">Check-in Studio</a>
    </div>
  </div>

  <div class="poster-card">
    <form method="GET" style="display:flex;gap:10px;align-items:end;">
      <div style="flex:1;">
        <label>Masukkan Kode Booking</label>
        <input type="text" name="code" value="<?= e($code) ?>" placeholder="Contoh: F07-A1B2C3" style="margin-bottom:0;">
      </div>
      <button type="submit" class="btn btn-chrome">Tampilkan Tiket</button>
    </form>
  </div>

  <?php if ($code !== '' && !$booking): ?>
    <div class="alert-err">Kode booking <strong><?= e($code) ?></strong> tidak ditemukan.</div>
  <?php elseif ($booking): ?>
    <?php $isTicketActive = in_array($booking['status'], ['confirmed', 'checked_in', 'completed'], true); ?>
    <div class="poster-card crimson-accent">
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div>
          <div class="brand-sub">ADMIT ONE • Y2K SESSION PASS</div>
          <h2 style="margin:4px 0;">KODE: <?= e($booking['booking_code']) ?></h2>
        </div>
        <div><?= statusBadge($booking['status']) ?></div>
      </div>

      <?php if (!$isTicketActive): ?>
        <div class="alert-err" style="margin-top:12px;">
          E-Ticket &amp; QR Code belum aktif. Status saat ini: <strong><?= e($booking['status']) ?></strong>. Silakan upload bukti bayar dan tunggu ACC Admin.
        </div>
      <?php else: ?>
        <div class="ticket-box">
          <div class="grid-2">
            <div>
              <p><strong>Cabang:</strong> <?= e($booking['city']) ?> — <?= e($booking['branch_name']) ?></p>
              <p><strong>Alamat:</strong> <?= e($booking['address']) ?></p>
              <p><strong>Booth Y2K:</strong> <?= e($booking['theme_name']) ?> (<?= e($booking['studio_code']) ?>)</p>
              <p><strong>Tanggal &amp; Jam:</strong> <?= e($booking['booking_date']) ?> • <?= e(substr($booking['slot_time'], 0, 5)) ?></p>
              <p><strong>Pemesan:</strong> <?= e($booking['customer_name']) ?></p>
              <p><strong>Total Bayar:</strong> <?= rupiah((int)$booking['grand_total']) ?></p>

              <?php if ($items): ?>
                <p><strong>Add-on:</strong></p>
                <ul>
                  <?php foreach ($items as $it): ?>
                    <li><?= e($it['addon_name']) ?> x<?= (int)$it['qty'] ?> (<?= rupiah((int)$it['subtotal']) ?>)</li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <?php if ((int)$booking['is_ldr_gift'] === 1): ?>
                <div class="ldr-box">
                  <strong>LDR SURPRISE GIFT UNTUK <?= strtoupper(e($booking['recipient_name'])) ?></strong><br>
                  <span>No. HP/WA: <?= e($booking['recipient_phone']) ?></span>
                  <p style="margin:8px 0 0;">"<?= e($booking['surprise_message']) ?>"</p>
                </div>
              <?php endif; ?>
            </div>

            <div style="text-align:center;">
              <div class="brand-sub" style="margin-bottom:8px;">QR CHECK-IN CODE</div>
              <img src="<?= e($qrImageUrl) ?>" alt="QR Code" style="background:#fff;padding:8px;border:2px solid #e11d48;">
              <div style="margin-top:8px;font-weight:bold;"><?= e($qrPayload) ?></div>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($booking['status'] === 'completed' && !empty($booking['photo_gallery_url'])): ?>
        <div class="poster-card" style="margin-top:16px;background:#11161f;">
          <h3>Hasil Foto Sesi Telah Terbit</h3>
          <p>Tautan ini dapat dibuka bersama oleh pengirim maupun penerima kejutan LDR.</p>
          <a href="gallery.php?code=<?= urlencode($booking['booking_code']) ?>" class="btn">Buka Galeri Hasil Foto</a>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
</body>
</html>