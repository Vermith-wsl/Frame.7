<?php
require_once __DIR__ . '/../config/db.php';

$code = trim($_GET['code'] ?? $_POST['booking_code'] ?? '');
$msg = '';
$err = '';
$booking = null;

$stmt = $pdo->prepare("
    SELECT b.*, s.theme_name, br.city, p.name AS package_name, u.name AS customer_name
    FROM bookings b
    JOIN studios s ON s.id = b.studio_id
    JOIN branches br ON br.id = s.branch_id
    LEFT JOIN photo_packages p ON p.id = b.package_id
    JOIN users u ON u.id = b.user_id
    WHERE b.booking_code = :code
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($code === '') {
        $err = 'Masukkan atau scan Kode Booking / payload QR Code.';
    } else {
        $stmt->execute([':code' => $code]);
        $booking = $stmt->fetch() ?: null;

        if (!$booking) {
            $err = 'Kode booking tidak ditemukan.';
        } elseif ($booking['status'] !== 'confirmed') {
            $err = 'Check-in hanya bisa dilakukan untuk booking berstatus confirmed. Status saat ini: ' . $booking['status'];
        } else {
            $upd = $pdo->prepare("UPDATE bookings SET status = 'checked_in' WHERE id = :id");
            $upd->execute([':id' => $booking['id']]);
            $msg = 'Check-in berhasil! Status booking ' . $booking['booking_code'] . ' berubah menjadi checked_in.';
            $stmt->execute([':code' => $code]);
            $booking = $stmt->fetch() ?: null;
        }
    }
} elseif ($code !== '') {
    $stmt->execute([':code' => $code]);
    $booking = $stmt->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Scan QR Check-in — FRAME.07</title>
  <link rel="stylesheet" href="../assets/y2k-chrome.css">
  <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1 class="brand-title">FRAME.07 CHECK-IN</h1>
      <div class="brand-sub">Scan QR Code Kamera / File &amp; Validasi Kode Booking</div>
    </div>
    <div class="nav-links">
      <a href="../public/index.php">Halaman Customer</a>
      <a href="index.php">Dashboard Admin</a>
    </div>
  </div>

  <?php if ($msg !== ''): ?><div class="alert-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

  <div class="grid-2">
    <div class="poster-card">
      <h3>Kamera Scan QR Code</h3>
      <div class="nav-links" style="margin-bottom:10px;">
        <button type="button" class="btn btn-sm btn-chrome" id="startCamBtn">Aktifkan Kamera QR</button>
        <button type="button" class="btn btn-sm" id="stopCamBtn">Matikan Kamera</button>
      </div>
      <div id="qr-reader" style="width:100%;max-width:360px;background:#0b0d11;border:1px solid #475569;"></div>
      <div class="brand-sub" style="margin-top:8px;">
        Arahkan QR Code E-Ticket ke kamera, atau input manual kode di sebelah kanan.
      </div>
    </div>

    <div class="poster-card crimson-accent">
      <h3>Proses Check-in Kode Booking</h3>
      <form method="POST" id="checkinForm">
        <label>Kode Booking atau Hasil Scan QR Code</label>
        <input type="text" name="booking_code" id="bookingCodeInput" value="<?= e($code) ?>" placeholder="Contoh: F07-A1B2C3" required>
        <button type="submit" class="btn">Proses Check-in (checked_in)</button>
      </form>

      <?php if ($booking): ?>
        <div class="ticket-box" style="margin-top:18px;">
          <p><strong>Kode:</strong> <?= e($booking['booking_code']) ?></p>
          <p><strong>Cabang &amp; Booth:</strong> <?= e($booking['city']) ?> — <?= e($booking['theme_name']) ?></p>
          <p><strong>Paket:</strong> <?= e($booking['package_name'] ?? 'Standar Booth') ?></p>
          <p><strong>Jadwal:</strong> <?= e($booking['booking_date']) ?> • <?= e(substr($booking['slot_time'], 0, 5)) ?></p>
          <p><strong>Customer:</strong> <?= e($booking['customer_name']) ?></p>
          <p><strong>Status:</strong> <?= statusBadge($booking['status']) ?></p>
          <?php if ((int)$booking['is_ldr_gift'] === 1): ?>
            <div class="ldr-box">
              <strong>LDR SURPRISE GIFT:</strong> <?= e($booking['recipient_name']) ?> — "<?= e($booking['surprise_message']) ?>"
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
let html5QrCode = null;
const codeInput = document.getElementById('bookingCodeInput');
const checkinForm = document.getElementById('checkinForm');
const startBtn = document.getElementById('startCamBtn');
const stopBtn = document.getElementById('stopCamBtn');

function extractCode(decodedText) {
  const trimmed = String(decodedText || '').trim();
  const match = trimmed.match(/F07-[A-Za-z0-9]+/);
  return match ? match[0].toUpperCase() : trimmed;
}

startBtn.addEventListener('click', async () => {
  if (!window.Html5Qrcode) {
    alert('Library QR belum termuat. Gunakan input manual kode booking.');
    return;
  }
  if (!html5QrCode) {
    html5QrCode = new Html5Qrcode('qr-reader');
  }
  try {
    await html5QrCode.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: { width: 220, height: 220 } },
      async (decodedText) => {
        codeInput.value = extractCode(decodedText);
        try { await html5QrCode.stop(); } catch (e) {}
        checkinForm.submit();
      },
      () => {}
    );
  } catch (err) {
    alert('Kamera tidak dapat diakses: ' + err);
  }
});

stopBtn.addEventListener('click', async () => {
  if (html5QrCode && html5QrCode.isScanning) {
    await html5QrCode.stop();
  }
});
</script>
</body>
</html>