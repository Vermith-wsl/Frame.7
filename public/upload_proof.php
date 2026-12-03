<?php
require_once __DIR__ . '/../config/db.php';

$code = trim($_GET['code'] ?? $_POST['booking_code'] ?? '');
$error = '';
$success = '';
$booking = null;

$stmt = $pdo->prepare("
    SELECT b.*, s.theme_name, br.city, u.name AS customer_name
    FROM bookings b
    JOIN studios s ON s.id = b.studio_id
    JOIN branches br ON br.id = s.branch_id
    JOIN users u ON u.id = b.user_id
    WHERE b.booking_code = :code
");

if ($code !== '') {
    $stmt->execute([':code' => $code]);
    $booking = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fileErr = $_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE;

    if (!$booking) {
        $error = 'Kode booking tidak ditemukan.';
    } elseif ($fileErr !== UPLOAD_ERR_OK || empty($_FILES['proof_file']['name'])) {
        $error = 'Pilih file foto/screenshot bukti transfer yang valid terlebih dahulu.';
    } else {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $origName = $_FILES['proof_file']['name'];
        $tmpName = $_FILES['proof_file']['tmp_name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            $error = 'Format file harus JPG, JPEG, PNG, atau WEBP.';
        } else {
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', $booking['booking_code']);
            $fileName = 'proof_' . $safeCode . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . $fileName;

            if (move_uploaded_file($tmpName, $destPath)) {
                $upd = $pdo->prepare("
                    UPDATE bookings
                    SET payment_proof = :proof, status = 'waiting_verification'
                    WHERE id = :id
                ");
                $upd->execute([
                    ':proof' => 'uploads/' . $fileName,
                    ':id' => $booking['id'],
                ]);

                $stmt->execute([':code' => $booking['booking_code']]);
                $booking = $stmt->fetch() ?: null;
                $success = 'Bukti bayar berhasil diunggah. Status berubah menjadi waiting_verification (menunggu ACC admin).';
            } else {
                $error = 'Gagal memindahkan file bukti transfer.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Upload Bukti Bayar — FRAME.07</title>
  <link rel="stylesheet" href="../assets/y2k-chrome.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1 class="brand-title">FRAME.07</h1>
      <div class="brand-sub">Upload Bukti Pembayaran</div>
    </div>
    <div class="nav-links">
      <a href="index.php">Booking Booth</a>
      <a href="eticket.php?code=<?= e($code) ?>">Cek E-Ticket</a>
      <a href="../admin/index.php">Dashboard Admin</a>
    </div>
  </div>

  <?php if ($error !== ''): ?><div class="alert-err"><?= e($error) ?></div><?php endif; ?>
  <?php if ($success !== ''): ?><div class="alert-ok"><?= e($success) ?></div><?php endif; ?>

  <div class="poster-card">
    <form method="GET" style="display:flex;gap:10px;align-items:end;">
      <div style="flex:1;">
        <label>Cari Kode Booking</label>
        <input type="text" name="code" value="<?= e($code) ?>" placeholder="Contoh: F07-A1B2C3" style="margin-bottom:0;">
      </div>
      <button type="submit" class="btn btn-chrome">Cari</button>
    </form>
  </div>

  <?php if ($booking): ?>
    <div class="poster-card crimson-accent">
      <h3>Detail Transaksi: <?= e($booking['booking_code']) ?></h3>
      <p>Cabang &amp; Booth: <strong><?= e($booking['city']) ?> — <?= e($booking['theme_name']) ?></strong></p>
      <p>Jadwal: <strong><?= e($booking['booking_date']) ?> (<?= e(substr($booking['slot_time'], 0, 5)) ?>)</strong></p>
      <p>Total Tagihan: <strong><?= rupiah((int)$booking['grand_total']) ?></strong></p>
      <p>Status Saat Ini: <?= statusBadge($booking['status']) ?></p>

      <?php if ((int)$booking['is_ldr_gift'] === 1): ?>
        <div class="ldr-box">
          <strong>LDR SURPRISE GIFT AKTIF</strong><br>
          Penerima: <?= e($booking['recipient_name']) ?> (<?= e($booking['recipient_phone']) ?>)<br>
          Pesan: "<?= e($booking['surprise_message']) ?>"
        </div>
      <?php endif; ?>

      <?php if (!empty($booking['payment_proof'])): ?>
        <p>Bukti Terunggah:</p>
        <img src="<?= e($booking['payment_proof']) ?>" alt="Bukti Bayar" style="max-width:260px;border:1px solid #64748b;margin-bottom:14px;">
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="booking_code" value="<?= e($booking['booking_code']) ?>">
        <label>Upload Foto / Screenshot Bukti Transfer (JPG, PNG, WEBP)</label>
        <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp" required>
        <button type="submit" class="btn">Kirim Bukti Bayar</button>
      </form>

      <?php if (in_array($booking['status'], ['confirmed', 'checked_in', 'completed'], true)): ?>
        <div style="margin-top:16px;">
          <a href="eticket.php?code=<?= urlencode($booking['booking_code']) ?>" class="btn btn-chrome">Buka E-Ticket &amp; QR Code</a>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
</body>
</html>