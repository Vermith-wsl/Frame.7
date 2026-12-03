<?php
require_once __DIR__ . '/../config/db.php';

$code = trim($_GET['code'] ?? '');
$booking = null;

if ($code !== '') {
    $stmt = $pdo->prepare("
        SELECT b.*, s.theme_name, br.city, u.name AS sender_name
        FROM bookings b
        JOIN studios s ON s.id = b.studio_id
        JOIN branches br ON br.id = s.branch_id
        JOIN users u ON u.id = b.user_id
        WHERE b.booking_code = :code
    ");
    $stmt->execute([':code' => $code]);
    $booking = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Galeri Hasil Foto — FRAME.07</title>
  <link rel="stylesheet" href="../assets/y2k-chrome.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1 class="brand-title">FRAME.07</h1>
      <div class="brand-sub">Shared Photo Gallery • Sender &amp; Receiver</div>
    </div>
    <div class="nav-links">
      <a href="index.php">Booking Booth</a>
      <a href="eticket.php?code=<?= e($code) ?>">Kembali ke E-Ticket</a>
    </div>
  </div>

  <?php if (!$booking): ?>
    <div class="alert-err">Data sesi tidak ditemukan. Masukkan kode booking yang valid.</div>
  <?php elseif ($booking['status'] !== 'completed' || empty($booking['photo_gallery_url'])): ?>
    <div class="alert-err">Hasil foto belum tersedia. Sesi harus berstatus <strong>completed</strong> dan tautan foto sudah diinput admin.</div>
  <?php else: ?>
    <div class="poster-card crimson-accent">
      <h2>Galeri Sesi <?= e($booking['booking_code']) ?></h2>
      <p>Cabang &amp; Booth: <strong><?= e($booking['city']) ?> — <?= e($booking['theme_name']) ?></strong></p>
      <p>Pengirim: <strong><?= e($booking['sender_name']) ?></strong>
        <?php if ((int)$booking['is_ldr_gift'] === 1): ?>
          &bull; Penerima LDR: <strong><?= e($booking['recipient_name']) ?></strong>
        <?php endif; ?>
      </p>

      <?php if ((int)$booking['is_ldr_gift'] === 1 && !empty($booking['surprise_message'])): ?>
        <div class="ldr-box">
          <strong>Pesan Kejutan LDR:</strong> "<?= e($booking['surprise_message']) ?>"
        </div>
      <?php endif; ?>

      <p><strong>Tautan Hasil Foto / Drive / Album:</strong></p>
      <p><a href="<?= e($booking['photo_gallery_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-chrome">Buka Link Hasil Foto Eksternal</a></p>

      <?php if (preg_match('/\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i', $booking['photo_gallery_url'])): ?>
        <div style="margin-top:16px;">
          <img src="<?= e($booking['photo_gallery_url']) ?>" alt="Hasil Foto Sesi" style="max-width:100%;border:2px solid #e2e8f0;">
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
</body>
</html>