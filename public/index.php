<?php
require_once __DIR__ . '/../config/db.php';

$branches = $pdo->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
$studios = $pdo->query("
    SELECT s.*, b.city, b.name AS branch_name
    FROM studios s
    JOIN branches b ON b.id = s.branch_id
    WHERE b.is_active = 1
    ORDER BY b.id ASC, s.id ASC
")->fetchAll();
$packages = $pdo->query("SELECT * FROM photo_packages ORDER BY id ASC")->fetchAll();
$addons = $pdo->query("SELECT * FROM addons ORDER BY id ASC")->fetchAll();
$slots = timeSlots();

$error = '';
$selectedBranchId = (int)($_GET['branch_id'] ?? ($branches[0]['id'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $studioId = (int)($_POST['studio_id'] ?? 0);
    $packageId = (int)($_POST['package_id'] ?? 0);
    $bookingDate = $_POST['booking_date'] ?? date('Y-m-d');
    $slotTime = $_POST['slot_time'] ?? '';
    $isLdrGift = isset($_POST['is_ldr_gift']) ? 1 : 0;
    $recipientName = trim($_POST['recipient_name'] ?? '');
    $recipientPhone = trim($_POST['recipient_phone'] ?? '');
    $surpriseMessage = trim($_POST['surprise_message'] ?? '');
    $addonQtys = $_POST['addon_qty'] ?? [];

    if ($customerName === '' || $customerPhone === '' || $studioId <= 0 || $packageId <= 0 || !isset($slots[$slotTime])) {
        $error = 'Lengkapi nama pemesan, nomor HP, booth Y2K, paket foto, tanggal, dan slot jam.';
    } elseif ($isLdrGift === 1 && ($recipientName === '' || $recipientPhone === '' || $surpriseMessage === '')) {
        $error = 'Mode LDR Surprise Gift aktif: wajib mengisi Nama Penerima, No. HP/WA Penerima, dan Pesan Kejutan.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmtStudio = $pdo->prepare("SELECT * FROM studios WHERE id = :id");
            $stmtStudio->execute([':id' => $studioId]);
            $studio = $stmtStudio->fetch();
            if (!$studio) {
                throw new RuntimeException('Booth Y2K tidak ditemukan.');
            }

            $stmtPkg = $pdo->prepare("SELECT * FROM photo_packages WHERE id = :id");
            $stmtPkg->execute([':id' => $packageId]);
            $pkg = $stmtPkg->fetch();
            if (!$pkg) {
                throw new RuntimeException('Kategori paket foto tidak ditemukan.');
            }

            if (!isSlotAvailable($pdo, $studioId, $bookingDate, $slotTime)) {
                throw new RuntimeException('Slot tanggal & jam tersebut sudah dibooking. Pilih jam lain.');
            }

            $stmtUser = $pdo->prepare("SELECT id FROM users WHERE phone = :phone LIMIT 1");
            $stmtUser->execute([':phone' => $customerPhone]);
            $userRow = $stmtUser->fetch();

            if ($userRow) {
                $userId = (int)$userRow['id'];
            } else {
                $emailDummy = 'guest_' . preg_replace('/\D/', '', $customerPhone) . '_' . rand(10, 99) . '@frame07.local';
                $passDummy = password_hash('password123', PASSWORD_DEFAULT);
                $insUser = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (:name, :email, :phone, :hash, 'customer')");
                $insUser->execute([
                    ':name' => $customerName,
                    ':email' => $emailDummy,
                    ':phone' => $customerPhone,
                    ':hash' => $passDummy,
                ]);
                $userId = (int)$pdo->lastInsertId();
            }

            $addonsTotal = 0;
            $preparedItems = [];
            if (is_array($addonQtys)) {
                $stmtAddon = $pdo->prepare("SELECT id, price FROM addons WHERE id = :id");
                foreach ($addonQtys as $addonId => $qtyRaw) {
                    $addonId = (int)$addonId;
                    $qty = max(0, (int)$qtyRaw);
                    if ($qty > 0) {
                        $stmtAddon->execute([':id' => $addonId]);
                        $addonRow = $stmtAddon->fetch();
                        if ($addonRow) {
                            $unitPrice = (int)$addonRow['price'];
                            $sub = $unitPrice * $qty;
                            $addonsTotal += $sub;
                            $preparedItems[] = [
                                'addon_id' => $addonId,
                                'qty' => $qty,
                                'unit_price' => $unitPrice,
                                'subtotal' => $sub,
                            ];
                        }
                    }
                }
            }

            $studioPrice = (int)$studio['price_per_session'];
            $pkgPrice = (int)$pkg['price'];
            $grandTotal = $studioPrice + $pkgPrice + $addonsTotal;
            $bookingCode = generateBookingCode();

            $insBooking = $pdo->prepare("
                INSERT INTO bookings (
                    booking_code, user_id, studio_id, package_id, booking_date, slot_time,
                    is_ldr_gift, recipient_name, recipient_phone, surprise_message,
                    package_price, studio_price, addons_total, grand_total, status
                ) VALUES (
                    :code, :user_id, :studio_id, :package_id, :booking_date, :slot_time,
                    :is_ldr_gift, :recipient_name, :recipient_phone, :surprise_message,
                    :pkg_price, :studio_price, :addons_total, :grand_total, 'pending_payment'
                )
            ");
            $insBooking->execute([
                ':code' => $bookingCode,
                ':user_id' => $userId,
                ':studio_id' => $studioId,
                ':package_id' => $packageId,
                ':booking_date' => $bookingDate,
                ':slot_time' => $slotTime,
                ':is_ldr_gift' => $isLdrGift,
                ':recipient_name' => $isLdrGift ? $recipientName : null,
                ':recipient_phone' => $isLdrGift ? $recipientPhone : null,
                ':surprise_message' => $isLdrGift ? $surpriseMessage : null,
                ':pkg_price' => $pkgPrice,
                ':studio_price' => $studioPrice,
                ':addons_total' => $addonsTotal,
                ':grand_total' => $grandTotal,
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            $insDetail = $pdo->prepare("
                INSERT INTO booking_addons (booking_id, addon_id, qty, unit_price, subtotal)
                VALUES (:booking_id, :addon_id, :qty, :unit_price, :subtotal)
            ");
            foreach ($preparedItems as $item) {
                $insDetail->execute([
                    ':booking_id' => $bookingId,
                    ':addon_id' => $item['addon_id'],
                    ':qty' => $item['qty'],
                    ':unit_price' => $item['unit_price'],
                    ':subtotal' => $item['subtotal'],
                ]);
            }

            $pdo->commit();
            header("Location: upload_proof.php?code=" . urlencode($bookingCode));
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>FRAME.07 — Y2K Self-Photo Studio & LDR Surprise Gift</title>
  <link rel="stylesheet" href="../assets/y2k-chrome.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1 class="brand-title">FRAME.07</h1>
      <div class="brand-sub">Y2K Self-Photo Studio &amp; LDR Surprise Gift[cite: 14]</div>
    </div>
    <div class="nav-links">
      <a href="index.php">Booking Booth</a>
      <a href="upload_proof.php">Upload Bukti</a>
      <a href="eticket.php">Cek E-Ticket</a>
      <a href="../admin/index.php">Dashboard Admin</a>
      <a href="../admin/checkin.php">Check-in QR</a>
    </div>
  </div>

  <?php if ($error !== ''): ?><div class="alert-err"><?= e($error) ?></div><?php endif; ?>

  <div class="poster-card">
    <h3>1. Pilih Cabang Kota</h3>
    <div class="nav-links">
      <?php foreach ($branches as $br): ?>
        <a href="?branch_id=<?= (int)$br['id'] ?>" class="<?= (int)$br['id'] === $selectedBranchId ? 'btn btn-sm' : '' ?>">
          <?= e($br['city']) ?> — <?= e($br['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="poster-card crimson-accent">
    <h3>2. Tema Booth Y2K Tersedia</h3>
    <div class="grid-3">
      <?php foreach ($studios as $st): ?>
        <div class="poster-card" style="margin-bottom:0;">
          <div class="badge badge-warn"><?= e($st['city']) ?> • <?= e($st['code']) ?></div>
          <h3 style="margin-top:8px;"><?= e($st['theme_name']) ?></h3>
          <div class="brand-sub" style="margin-bottom:8px;"><?= e($st['y2k_style']) ?></div>
          <div>Harga / Sesi: <strong><?= rupiah((int)$st['price_per_session']) ?></strong></div>
          <div>Kapasitas: <?= (int)$st['capacity'] ?> org • Durasi: <?= (int)$st['slot_duration_mins'] ?> mnt</div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <form method="POST" class="poster-card" id="bookingForm">
    <h3>3. Form Reservasi, Paket Foto &amp; LDR Surprise Gift</h3>

    <div class="grid-2">
      <div>
        <label>Nama Pemesan / Pengirim</label>
        <input type="text" name="customer_name" required placeholder="Contoh: Daffa">

        <label>No. HP / WhatsApp Pemesan</label>
        <input type="text" name="customer_phone" required placeholder="081234567890">

        <label>Pilih Tema Booth Y2K</label>
        <select name="studio_id" id="studioSelect" required>
          <?php foreach ($studios as $st): ?>
            <option value="<?= (int)$st['id'] ?>" data-price="<?= (int)$st['price_per_session'] ?>" <?= (int)$st['branch_id'] === $selectedBranchId ? 'selected' : '' ?>>
              [<?= e($st['city']) ?>] <?= e($st['theme_name']) ?> (<?= rupiah((int)$st['price_per_session']) ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <label>Kategori Paket Foto (Solo / Pasangan &amp; Aksesoris)</label>
        <select name="package_id" id="packageSelect" required>
          <?php foreach ($packages as $pk): ?>
            <option value="<?= (int)$pk['id'] ?>" data-price="<?= (int)$pk['price'] ?>">
              <?= e($pk['name']) ?> — <?= rupiah((int)$pk['price']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label>Tanggal Sesi</label>
        <input type="date" name="booking_date" id="bookingDate" value="<?= e(date('Y-m-d')) ?>" required>

        <label>Slot Jam (Anti-Bentrok Otomatis)</label>
        <select name="slot_time" id="slotSelect" required>
          <?php foreach ($slots as $val => $label): ?>
            <option value="<?= e($val) ?>"><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <div class="ldr-box">
          <label style="margin-bottom:8px;color:#fda4af;">
            <input type="checkbox" name="is_ldr_gift" id="ldrToggle" style="width:auto;margin-right:6px;">
            Aktifkan Toggle "LDR Surprise Gift"
          </label>
          <div id="ldrFields" style="display:none;">
            <label>Nama Penerima Kejutan</label>
            <input type="text" name="recipient_name" placeholder="Nama pasangan / sahabat LDR">

            <label>No. HP / WhatsApp Penerima</label>
            <input type="text" name="recipient_phone" placeholder="08xxxxxxxxxx">

            <label>Pesan Kejutan</label>
            <textarea name="surprise_message" rows="3" placeholder="Tulis pesan kejutan untuk sesi foto Y2K ini..."></textarea>
          </div>
        </div>

        <label>Pilih Tambahan Waktu, Cetak Foto Langsung &amp; Add-on</label>
        <table>
          <thead>
            <tr>
              <th>Item</th>
              <th>Harga</th>
              <th>Qty</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($addons as $ad): ?>
              <tr>
                <td><?= e($ad['name']) ?> <span class="brand-sub">(<?= e($ad['category']) ?>)</span></td>
                <td><?= rupiah((int)$ad['price']) ?></td>
                <td style="width:85px;">
                  <input type="number" class="addon-qty" data-price="<?= (int)$ad['price'] ?>" name="addon_qty[<?= (int)$ad['id'] ?>]" min="0" max="10" value="0" style="margin-bottom:0;">
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="total-banner" style="margin-top:16px;">
      Estimasi Total Pembayaran: <span id="grandTotalText" style="color:#fda4af;">Rp0</span>
    </div>

    <button type="submit" class="btn">Checkout &amp; Lanjut Upload Bukti Bayar</button>
  </form>
</div>

<script>
const ldrToggle = document.getElementById('ldrToggle');
const ldrFields = document.getElementById('ldrFields');
ldrToggle.addEventListener('change', () => {
  ldrFields.style.display = ldrToggle.checked ? 'block' : 'none';
});

const studioSelect = document.getElementById('studioSelect');
const packageSelect = document.getElementById('packageSelect');
const addonInputs = document.querySelectorAll('.addon-qty');
const grandTotalText = document.getElementById('grandTotalText');

function formatRp(num) {
  return 'Rp' + Number(num || 0).toLocaleString('id-ID');
}

function recalcTotal() {
  const sOpt = studioSelect.options[studioSelect.selectedIndex];
  const pOpt = packageSelect.options[packageSelect.selectedIndex];
  const studioPrice = Number(sOpt ? sOpt.dataset.price : 0);
  const pkgPrice = Number(pOpt ? pOpt.dataset.price : 0);
  let addonsSum = 0;
  addonInputs.forEach(inp => {
    const qty = Math.max(0, Number(inp.value || 0));
    const price = Number(inp.dataset.price || 0);
    addonsSum += qty * price;
  });
  grandTotalText.textContent = formatRp(studioPrice + pkgPrice + addonsSum);
}

studioSelect.addEventListener('change', recalcTotal);
packageSelect.addEventListener('change', recalcTotal);
addonInputs.forEach(inp => inp.addEventListener('input', recalcTotal));
recalcTotal();
</script>
</body>
</html>