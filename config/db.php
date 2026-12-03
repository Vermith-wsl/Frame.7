<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_HOST = '127.0.0.1';
$DB_NAME = 'frame07_db';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
}

function e(?string $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function rupiah(int $amount): string {
    return 'Rp' . number_format($amount, 0, ',', '.');
}

function generateBookingCode(): string {
    return 'F07-' . strtoupper(bin2hex(random_bytes(3)));
}

function timeSlots(): array {
    return [
        '10:00:00' => '10:00 - 10:20',
        '10:30:00' => '10:30 - 10:50',
        '11:00:00' => '11:00 - 11:20',
        '13:00:00' => '13:00 - 13:20',
        '13:30:00' => '13:30 - 13:50',
        '15:00:00' => '15:00 - 15:20',
        '16:30:00' => '16:30 - 16:50',
        '19:00:00' => '19:00 - 19:20',
    ];
}

function isSlotAvailable(PDO $pdo, int $studioId, string $date, string $slotTime): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM bookings
        WHERE studio_id = :studio_id
          AND booking_date = :booking_date
          AND slot_time = :slot_time
          AND status NOT IN ('rejected', 'cancelled')
    ");
    $stmt->execute([
        ':studio_id' => $studioId,
        ':booking_date' => $date,
        ':slot_time' => $slotTime,
    ]);
    return (int)$stmt->fetchColumn() === 0;
}

function statusBadge(string $status): string {
    $labels = [
        'pending_payment' => 'MENUNGGU BAYAR',
        'waiting_verification' => 'MENUNGGU ACC ADMIN',
        'confirmed' => 'CONFIRMED (E-TICKET AKTIF)',
        'checked_in' => 'CHECKED-IN STUDIO',
        'completed' => 'COMPLETED (FOTO SIAP)',
        'rejected' => 'DITOLAK',
        'cancelled' => 'DIBATALKAN',
    ];
    $cls = match ($status) {
        'confirmed', 'checked_in', 'completed' => 'badge-ok',
        'waiting_verification', 'pending_payment' => 'badge-warn',
        default => 'badge-err',
    };
    $text = e($labels[$status] ?? strtoupper($status));
    return "<span class=\"badge {$cls}\">{$text}</span>";
}

function baseUrl(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080';
    return $scheme . '://' . $host;
}