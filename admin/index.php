<?php
require_once __DIR__ . '/../config/db.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_package') {
            $name = trim($_POST['pkg_name'] ?? '');
            $catType = $_POST['category_type'] ?? 'solo';
            $incAcc = isset($_POST['includes_accessories']) ? 1 : 0;
            $price = max(0, (int)($_POST['pkg_price'] ?? 0));
            $desc = trim($_POST['pkg_desc'] ?? '');

            if ($name === '' || $price <= 0) {
                throw new RuntimeException('Nama paket dan harga wajib diisi.');
            }
            if (!in_array($catType, ['solo', 'couple'], true)) {
                $catType = 'solo';
            }

            $ins = $pdo->prepare("
                INSERT INTO photo_packages (name, category_type, includes_accessories, price, description)
                VALUES (:name, :cat, :acc, :price, :desc)
            ");
            $ins->execute([
                ':name' => $name,
                ':cat' => $catType,
                ':acc' => $incAcc,
                ':price' => $price,
                ':desc' => $desc !== '' ? $desc : null,
            ]);
            $msg = 'Kategori paket foto baru berhasil ditambahkan.';
        } elseif ($action === 'update_package_price') {
            $pkgId = (int)($_POST['package_id'] ?? 0);
            $price = max(0, (int)($_POST['price'] ?? 0));
            $incAcc = isset($_POST['includes_accessories']) ? 1 : 0;

            $upd = $pdo->prepare("
                UPDATE photo_packages
                SET price = :price, includes_accessories = :acc
                WHERE id = :id
            ");
            $upd->execute([':price' => $price, ':acc' => $incAcc, ':id' => $pkgId]);
            $msg = 'Harga & status aksesoris paket berhasil diperbarui.';
        } elseif ($action === 'add_addon') {
            $name = trim($_POST['addon_name'] ?? '');
            $cat = $_POST['addon_category'] ?? 'props';
            $price = max(0, (int)($_POST['addon_price'] ?? 0));
            $stock = max(1, (int)($_POST['addon_stock'] ?? 100));

            $allowedCat = ['print', 'frame', 'props', 'time', 'digital'];
            if (!in_array($cat, $allowedCat, true)) {
                $cat = 'props';
            }
            if ($name === '' || $price <= 0) {
                throw new RuntimeException('Nama item dan harga wajib diisi.');
            }

            $ins = $pdo->prepare("
                INSERT INTO addons (name, category, price, stock)
                VALUES (:name, :cat, :price, :stock)
            ");
            $ins->execute([
                ':name' => $name,
                ':cat' => $cat,
                ':price' => $price,
                ':stock' => $stock,
            ]);
            $msg = 'Item harga (tambah waktu / cetak foto / aksesoris) berhasil ditambahkan.';
        } elseif ($action === 'update_addon_price') {
            $addonId = (int)($_POST['addon_id'] ?? 0);
            $price = max(0, (int)($_POST['price'] ?? 0));
            $upd = $pdo->prepare("UPDATE addons SET price = :price WHERE id = :id");
            $upd->execute([':price' => $price, ':id' => $addonId]);
            $msg = 'Harga item berhasil diperbarui.';
        } else {
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            if ($bookingId <= 0) {
                throw new RuntimeException('ID booking tidak valid.');
            }

            if ($action === 'approve_payment') {
                $upd = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = :id");
                $upd->execute([':id' => $bookingId]);
                $msg = 'Pembayaran di-ACC. Status berubah menjadi confirmed dan E-Ticket + QR aktif.';
            } elseif ($action === 'reject_payment') {
                $upd = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = :id");
                $upd->execute([':id' => $bookingId]);
                $msg = 'Pembayaran ditolak. Status berubah menjadi rejected.';
            } elseif ($action === 'checkin_booking') {
                $upd = $pdo->prepare("
                    UPDATE bookings
                    SET status = 'checked_in'
                    WHERE id = :id AND status = 'confirmed'
                ");
                $upd->execute([':id' => $bookingId]);
                if ($upd->rowCount() === 0) {
                    throw new RuntimeException('Check-in hanya bisa diproses untuk booking berstatus confirmed.');
                }
                $msg = 'Check-in studio berhasil divalidasi (status menjadi checked_in).';
            } elseif ($action === 'complete_session') {
                $photoUrl = trim($_POST['photo_gallery_url'] ?? '');
                if ($photoUrl === '') {
                    throw new RuntimeException('Isi tautan hasil foto terlebih dahulu sebelum menandai completed.');
                }
                $upd = $pdo->prepare("
                    UPDATE bookings
                    SET photo_gallery_url = :url, status = 'completed'
                    WHERE id = :id
                ");
                $upd->execute([':url' => $photoUrl, ':id' => $bookingId]);
                $msg = 'Sesi ditandai completed dan tautan galeri foto siap diakses.';
            }
        }
    } catch (Throwable $ex) {
        $err = $ex->getMessage();
    }
}

$packages = $pdo->query("SELECT * FROM photo_packages ORDER BY id ASC")->fetchAll();
$addons = $pdo->query("SELECT * FROM addons ORDER BY id ASC")->fetchAll();
$bookings = $pdo->query("
    SELECT b.*, s.theme_name, br.city, p.name AS package_name, u.name AS customer_name, u.phone AS customer_phone
    FROM bookings b
    JOIN studios s ON s.id = b.studio_id
    JOIN branches br ON br.id = s.branch_id
    LEFT JOIN photo_packages p ON p.id = b.package_id
    JOIN users u ON u.id = b.user_id
    ORDER BY b.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Admin — FRAME.07</title>
  <link rel="stylesheet" href="../assets/y2k-chrome.css">
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1 class="brand-title">FRAME.07 ADMIN</h1>
      <div class="brand-sub">Paket Foto, Harga Waktu/Cetak/Aksesoris, ACC Bayar &amp; Check-in</div>
    </div>
    <div class="nav-links">
      <a href="../public/index.php">Halaman Customer</a>
      <a href="checkin.php">Scan QR Check-in</a>
    </div>
  </div>

  <?php if ($msg !== ''): ?><div class="alert-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($err !== ''): ?><div class="alert-err"><?= e($err) ?></div><?php endif; ?>

  <div class="grid-2">
    <div class="poster-card">
      <h3>Kategori Paket Foto (Solo / Pasangan &amp; Aksesoris)</h3>
      <form method="POST" style="margin-bottom:14px;">
        <input type="hidden" name="action" value="add_package">
        <label>Nama Paket</label>
        <input type="text" name="pkg_name" placeholder="Contoh: Solo + Aksesoris Lengkap" required>

        <div class="grid-2" style="gap:10px;">
          <div>
            <label>Kategori</label>
            <select name="category_type">
              <option value="solo">Solo</option>
              <option value="couple">Pasangan (Couple)</option>
            </select>
          </div>
          <div>
            <label>Harga Paket (Rp)</label>
            <input type="number" name="pkg_price" min="0" step="1000" value="65000" required>
          </div>
        </div>

        <label style="margin-bottom:10px;">
          <input type="checkbox" name="includes_accessories" value="1" style="width:auto;margin-right:6px;">
          Termasuk Penambahan Aksesoris (centang jika +aksesoris, kosongkan jika tanpa aksesoris)
        </label>

        <label>Keterangan Singkat</label>
        <input type="text" name="pkg_desc" placeholder="Opsional">
        <button type="submit" class="btn btn-chrome btn-sm">Tambah Kategori Paket</button>
      </form>

      <table>
        <thead>
          <tr>
            <th>Paket</th>
            <th>Aksesoris</th>
            <th>Harga</th>
            <th>Update</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($packages as $p): ?>
            <tr>
              <td>
                <strong><?= e($p['name']) ?></strong><br>
                <span class="brand-sub"><?= strtoupper(e($p['category_type'])) ?></span>
              </td>
              <td><?= (int)$p['includes_accessories'] === 1 ? '+ Aksesoris' : 'Tanpa Aksesoris' ?></td>
              <td>
                <form method="POST" style="display:flex;gap:6px;align-items:center;">
                  <input type="hidden" name="action" value="update_package_price">
                  <input type="hidden" name="package_id" value="<?= (int)$p['id'] ?>">
                  <input type="number" name="price" value="<?= (int)$p['price'] ?>" min="0" step="1000" style="width:105px;margin-bottom:0;padding:5px 7px;">
                  <label style="margin:0;font-size:0.72rem;white-space:nowrap;">
                    <input type="checkbox" name="includes_accessories" value="1" <?= (int)$p['includes_accessories'] === 1 ? 'checked' : '' ?> style="width:auto;margin:0;"> +Aks
                  </label>
                  <button type="submit" class="btn btn-sm">Simpan</button>
                </form>
              </td>
              <td><?= rupiah((int)$p['price']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="poster-card crimson-accent">
      <h3>Harga Tambah Waktu, Cetak Foto Langsung &amp; Aksesoris</h3>
      <form method="POST" style="margin-bottom:14px;">
        <input type="hidden" name="action" value="add_addon">
        <label>Nama Item / Layanan Tambahan</label>
        <input type="text" name="addon_name" placeholder="Contoh: Tambah Waktu 15 Menit / Cetak Foto Strip" required>

        <div class="grid-2" style="gap:10px;">
          <div>
            <label>Jenis Item</label>
            <select name="addon_category">
              <option value="time">Tambah Waktu (time)</option>
              <option value="print">Cetak Foto Langsung (print)</option>
              <option value="props">Aksesoris / Props (props)</option>
              <option value="frame">Frame (frame)</option>
              <option value="digital">Digital / Softfile (digital)</option>
            </select>
          </div>
          <div>
            <label>Harga (Rp)</label>
            <input type="number" name="addon_price" min="0" step="1000" value="20000" required>
          </div>
        </div>

        <label>Stok / Kuota</label>
        <input type="number" name="addon_stock" min="1" value="100">
        <button type="submit" class="btn btn-sm">Tambah Harga Item</button>
      </form>

      <table>
        <thead>
          <tr>
            <th>Item</th>
            <th>Jenis</th>
            <th>Atur Harga</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($addons as $ad): ?>
            <tr>
              <td><?= e($ad['name']) ?></td>
              <td><?= e($ad['category']) ?></td>
              <td>
                <form method="POST" style="display:flex;gap:6px;align-items:center;">
                  <input type="hidden" name="action" value="update_addon_price">
                  <input type="hidden" name="addon_id" value="<?= (int)$ad['id'] ?>">
                  <input type="number" name="price" value="<?= (int)$ad['price'] ?>" min="0" step="1000" style="width:110px;margin-bottom:0;padding:5px 7px;">
                  <button type="submit" class="btn btn-sm btn-chrome">Simpan</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="poster-card">
    <h3>Validasi Pembayaran, Check-in Studio &amp; Hasil Foto</h3>
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Kode &amp; Jadwal</th>
            <th>Customer / LDR</th>
            <th>Booth, Paket &amp; Total</th>
            <th>Bukti Bayar</th>
            <th>Status</th>
            <th>Validasi Admin &amp; Foto</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td>
                <strong><?= e($b['booking_code']) ?></strong><br>
                <?= e($b['booking_date']) ?><br>
                <?= e(substr($b['slot_time'], 0, 5)) ?>
              </td>
              <td>
                <?= e($b['customer_name']) ?> (<?= e($b['customer_phone']) ?>)
                <?php if ((int)$b['is_ldr_gift'] === 1): ?>
                  <div class="ldr-box" style="padding:6px 8px;margin:6px 0 0;font-size:0.76rem;">
                    <strong>LDR Gift</strong> -> <?= e($b['recipient_name']) ?><br>
                    "<?= e($b['surprise_message']) ?>"
                  </div>
                <?php endif; ?>
              </td>
              <td>
                [<?= e($b['city']) ?>] <?= e($b['theme_name']) ?><br>
                <span class="brand-sub">Paket: <?= e($b['package_name'] ?? 'Standar Booth') ?></span><br>
                <strong><?= rupiah((int)$b['grand_total']) ?></strong>
              </td>
              <td>
                <?php if (!empty($b['payment_proof'])): ?>
                  <a href="../public/<?= e($b['payment_proof']) ?>" target="_blank">
                    <img src="../public/<?= e($b['payment_proof']) ?>" alt="Bukti" style="width:72px;height:72px;object-fit:cover;border:1px solid #64748b;">
                  </a>
                <?php else: ?>
                  <span class="brand-sub">Belum upload</span>
                <?php endif; ?>
              </td>
              <td><?= statusBadge($b['status']) ?></td>
              <td style="min-width:240px;">
                <?php if (in_array($b['status'], ['pending_payment', 'waiting_verification'], true)): ?>
                  <form method="POST" style="display:inline-block;margin-bottom:6px;">
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <input type="hidden" name="action" value="approve_payment">
                    <button type="submit" class="btn btn-sm btn-chrome">ACC Bayar</button>
                  </form>
                  <form method="POST" style="display:inline-block;margin-bottom:6px;">
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <input type="hidden" name="action" value="reject_payment">
                    <button type="submit" class="btn btn-sm">Tolak</button>
                  </form>
                <?php endif; ?>

                <?php if ($b['status'] === 'confirmed'): ?>
                  <form method="POST" style="display:inline-block;margin-bottom:6px;">
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <input type="hidden" name="action" value="checkin_booking">
                    <button type="submit" class="btn btn-sm btn-chrome">Check-in Studio</button>
                  </form>
                <?php endif; ?>

                <?php if (in_array($b['status'], ['confirmed', 'checked_in', 'completed'], true)): ?>
                  <form method="POST" style="margin-top:4px;">
                    <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                    <input type="hidden" name="action" value="complete_session">
                    <input type="text" name="photo_gallery_url" value="<?= e($b['photo_gallery_url']) ?>" placeholder="Link album / foto hasil sesi" style="margin-bottom:6px;padding:6px 8px;font-size:0.78rem;">
                    <button type="submit" class="btn btn-sm">Simpan Foto &amp; Completed</button>
                  </form>
                <?php endif; ?>

                <div style="margin-top:6px;">
                  <a href="../public/eticket.php?code=<?= urlencode($b['booking_code']) ?>" style="color:#93c5fd;font-size:0.78rem;">Lihat E-Ticket</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>