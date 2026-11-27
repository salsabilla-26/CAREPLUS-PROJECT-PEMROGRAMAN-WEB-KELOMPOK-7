<?php
declare(strict_types=1);

function seed_demo_users(PDO $pdo): void
{
    $accounts = [
        ['Admin CarePlus', 'admin@careplus.id', 'admin', 'Admin CARE+', null],
        ['Dewi Lestari', 'pasien@careplus.id', 'pasien', null, null],
        ['dr. Andi Pratama', 'dokter@careplus.id', 'dokter', 'Dokter Umum • STR terverifikasi', 'assets/doctor-andi.jpg'],
        ['dr. Sari Wulandari, Sp.A', 'sari@careplus.id', 'dokter', 'Dokter Anak • STR terverifikasi', 'assets/doctor-sari.jpg'],
        ['Apotek Sehat Purwokerto', 'apotek@careplus.id', 'apoteker', 'Apotek mitra • SIA-001', null],
        ['Budi Santoso', 'ojek@careplus.id', 'ojek', 'Mitra pengantaran • R 1234 AB', null],
    ];

    $find = $pdo->prepare('SELECT id, photo_path FROM users WHERE email = ? LIMIT 1');
    $insert = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role, status, detail, photo_path)
         VALUES (?, ?, ?, ?, 'verified', ?, ?)"
    );
    $updatePhoto = $pdo->prepare('UPDATE users SET photo_path = ? WHERE id = ?');

    foreach ($accounts as [$name, $email, $role, $detail, $photo]) {
        $find->execute([$email]);
        $existing = $find->fetch();
        if (!$existing) {
            $insert->execute([$name, $email, password_hash('demo123', PASSWORD_DEFAULT), $role, $detail, $photo]);
        } elseif ($photo !== null && $existing['photo_path'] !== $photo) {
            $updatePhoto->execute([$photo, $existing['id']]);
        }
    }

    $pharmacy = $pdo->prepare(
        "SELECT id FROM users WHERE email = 'apotek@careplus.id'
         AND role = 'apoteker' AND status = 'verified' LIMIT 1"
    );
    $pharmacy->execute();
    $pharmacyId = $pharmacy->fetchColumn();
    if ($pharmacyId) {
        $inventoryCount = $pdo->prepare('SELECT COUNT(*) FROM pharmacy_inventory WHERE pharmacy_id = ?');
        $inventoryCount->execute([(int) $pharmacyId]);
        if ((int) $inventoryCount->fetchColumn() === 0) {
            $pdo->prepare(
                'INSERT IGNORE INTO pharmacy_inventory (pharmacy_id, medicine_id, price, stock, active)
                 SELECT ?, id, price, stock, active FROM medicines WHERE active = 1'
            )->execute([(int) $pharmacyId]);
        }
    }
}
