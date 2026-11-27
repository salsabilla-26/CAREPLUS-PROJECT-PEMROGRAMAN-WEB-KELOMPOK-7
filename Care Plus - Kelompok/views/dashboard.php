<?php
$roleTabs = [
    'pasien' => ['Cari Dokter', 'Konsultasi', 'Katalog Obat', 'Pesanan', 'BMI'],
    'dokter' => ['Konsultasi'],
    'apoteker' => ['Pesanan', 'Inventaris'],
    'ojek' => ['Pengantaran'],
    'admin' => ['Verifikasi', 'Data CARE+', 'Statistik'],
];
$tabs = $roleTabs[$user['role']];
$tab = (string) ($_GET['tab'] ?? $tabs[0]);
if (!in_array($tab, $tabs, true)) {
    $tab = $tabs[0];
}
$meta = [
    'pasien' => ['RUANG KESEHATAN PRIBADI', 'Kelola perjalanan sehatmu dari satu tempat.', 'Semua layanan kesehatanmu tersusun rapi dan siap diakses kapan saja.'],
    'dokter' => ['RUANG PRAKTIK DOKTER', 'Dampingi pasien dengan lebih mudah.', 'Pantau konsultasi dan lanjutkan percakapan dengan pasien dalam satu ruang kerja.'],
    'apoteker' => ['DASHBOARD APOTEK', 'Pesanan tertata, pelayanan lebih cepat.', 'Kelola pesanan masuk dan bantu pasien mendapatkan obat yang dibutuhkan.'],
    'ojek' => ['MITRA PENGANTARAN', 'Antar kebutuhan sehat sampai tujuan.', 'Lihat pesanan yang siap diambil dan pantau perjalanan yang sedang kamu antar.'],
    'admin' => ['PUSAT KENDALI CARE+', 'Ringkasan layanan dalam satu panel.', 'Pantau pengguna, verifikasi mitra, dan aktivitas layanan CARE+.'],
][$user['role']];

$consultCounts = ['total' => 0, 'waiting' => 0, 'complete' => 0];
$orderCounts = ['processing' => 0, 'pending_payment' => 0, 'ready' => 0, 'active' => 0, 'complete' => 0];
$bmiCount = 0;
$pendingUsers = 0;
$activeUsers = 0;
$totalOrders = 0;

if (in_array($user['role'], ['pasien', 'dokter'], true)) {
    $column = $user['role'] === 'pasien' ? 'patient_id' : 'doctor_id';
    $statement = $pdo->prepare(
        "SELECT COUNT(*) AS total,
                SUM(status = 'menunggu') AS waiting,
                SUM(status = 'selesai') AS complete
         FROM consultations WHERE {$column} = ?"
    );
    $statement->execute([$user['id']]);
    $consultCounts = array_map('intval', $statement->fetch() ?: $consultCounts);
}
if ($user['role'] === 'pasien') {
    $statement = $pdo->prepare(
        "SELECT COUNT(*) FROM orders WHERE patient_id = ? AND status <> 'selesai'"
    );
    $statement->execute([$user['id']]);
    $orderCounts['active'] = (int) $statement->fetchColumn();
    $statement = $pdo->prepare('SELECT COUNT(*) FROM bmi_records WHERE patient_id = ?');
    $statement->execute([$user['id']]);
    $bmiCount = (int) $statement->fetchColumn();
} elseif ($user['role'] === 'apoteker') {
    $statement = $pdo->prepare(
        "SELECT SUM(status = 'diproses' AND payment_status = 'lunas') AS processing,
                SUM(status = 'diproses' AND payment_status = 'belum_bayar') AS pending_payment,
                SUM(status = 'siap_diantar') AS ready, COUNT(*) AS total
         FROM orders WHERE pharmacy_id = ?"
    );
    $statement->execute([$user['id']]);
    $counts = $statement->fetch() ?: [];
    $orderCounts['processing'] = (int) ($counts['processing'] ?? 0);
    $orderCounts['pending_payment'] = (int) ($counts['pending_payment'] ?? 0);
    $orderCounts['ready'] = (int) ($counts['ready'] ?? 0);
    $orderCounts['active'] = (int) ($counts['total'] ?? 0);
} elseif ($user['role'] === 'ojek') {
    $statement = $pdo->query(
        "SELECT COUNT(*) FROM orders
         WHERE status = 'siap_diantar' AND driver_id IS NULL AND payment_status = 'lunas'"
    );
    $orderCounts['ready'] = (int) $statement->fetchColumn();
    $statement = $pdo->prepare(
        "SELECT SUM(status = 'dalam_perjalanan') AS active,
                SUM(status = 'selesai') AS complete
         FROM orders WHERE driver_id = ?"
    );
    $statement->execute([$user['id']]);
    $counts = $statement->fetch() ?: [];
    $orderCounts['active'] = (int) ($counts['active'] ?? 0);
    $orderCounts['complete'] = (int) ($counts['complete'] ?? 0);
} elseif ($user['role'] === 'admin') {
    $pendingUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    $activeUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'verified'")->fetchColumn();
    $totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
}

$metrics = match ($user['role']) {
    'pasien' => [
        ['💬', 'Konsultasi', $consultCounts['total'], 'Buka riwayat konsultasi'],
        ['📦', 'Pesanan aktif', $orderCounts['active'], 'Pantau status pesanan'],
        ['⚖️', 'Catatan BMI', $bmiCount, 'Lihat riwayat BMI'],
    ],
    'dokter' => [
        ['💬', 'Konsultasi', $consultCounts['total'], 'Pasien ditangani'],
        ['⏳', 'Perlu dibalas', $consultCounts['waiting'], 'Menunggu respons'],
        ['✓', 'Selesai', $consultCounts['complete'], 'Konsultasi tuntas'],
    ],
    'apoteker' => [
        ['📥', 'Lunas diproses', $orderCounts['processing'], 'Siap diperiksa'],
        ['🛵', 'Siap dikirim', $orderCounts['ready'], 'Menunggu mitra antar'],
        ['💳', 'Menunggu bayar', $orderCounts['pending_payment'], 'Belum bisa diproses'],
    ],
    'ojek' => [
        ['🛍️', 'Siap diambil', $orderCounts['ready'], 'Tersedia untuk mitra'],
        ['🛵', 'Dalam perjalanan', $orderCounts['active'], 'Pengantaran aktif'],
        ['✓', 'Selesai', $orderCounts['complete'], 'Pesanan diantar'],
    ],
    default => [
        ['👥', 'Pengguna aktif', $activeUsers, 'Semua peran'],
        ['⏳', 'Perlu verifikasi', $pendingUsers, 'Menunggu persetujuan'],
        ['📦', 'Total pesanan', $totalOrders, 'Aktivitas layanan'],
    ],
};
$patientMetricTabs = ['Konsultasi', 'Pesanan', 'BMI'];
$metricIcon = ['pasien' => '✚', 'dokter' => '✚', 'apoteker' => '✚', 'ojek' => '✚', 'admin' => '✚'][$user['role']];
$sectionDescriptions = [
    'Cari Dokter' => 'Pilih dokter yang sesuai dan mulai konsultasi.',
    'Konsultasi' => 'Percakapan dan resep digital tersimpan di sini.',
    'Katalog Obat' => 'Cari produk kesehatan dan kelola keranjang belanja.',
    'Pesanan' => 'Lihat rincian dan status terbaru pesanan.',
    'Inventaris' => 'Atur harga, stok, dan ketersediaan obat untuk apotek Anda.',
    'BMI' => 'Catat tinggi dan berat badan untuk melihat riwayat BMI.',
    'Pengantaran' => 'Ambil pesanan yang siap dikirim dan perbarui statusnya.',
    'Verifikasi' => 'Tinjau data mitra sebelum memberikan akses.',
    'Data CARE+' => 'Lihat daftar pasien, dokter, mitra pengantaran, dan katalog obat.',
    'Statistik' => 'Ringkasan aktivitas pengguna dan layanan CARE+.',
];
?>
<section class="dash-page">
    <div class="wrap dash-wrap">
        <section class="dash-hero" data-role="<?= h($user['role']) ?>">
            <div class="dash-welcome">
                <span class="dash-kicker"><?= h($meta[0]) ?></span>
                <h1>Halo, <?= h($user['name']) ?></h1>
                <p><?= h($meta[1]) ?> <?= h($meta[2]) ?></p>
                <div class="dash-roleline">
                    <?php if ($user['role'] === 'dokter' && $user['photo_path']): ?>
                        <img class="dash-role-photo" src="<?= h($user['photo_path']) ?>" alt="">
                    <?php else: ?>
                        <span class="dash-role-icon"><?= h($metricIcon) ?></span>
                    <?php endif; ?>
                    <span>Masuk sebagai <b><?= h(role_name($user['role'])) ?></b></span>
                    <span class="dash-online"><i></i>Siap melayani</span>
                </div>
            </div>
            <div class="dash-metrics">
                <?php foreach ($metrics as $index => [$icon, $label, $value, $note]): ?>
                    <?php if ($user['role'] === 'pasien'): ?>
                        <a class="dash-metric" href="index.php?page=dashboard&amp;tab=<?= rawurlencode($patientMetricTabs[$index]) ?>" aria-label="<?= h($label . ': ' . $value . '. ' . $note) ?>">
                    <?php else: ?>
                        <div class="dash-metric">
                    <?php endif; ?>
                        <span class="dash-metric-icon"><?= h($icon) ?></span><span class="dash-metric-value"><?= h((string) $value) ?></span><span class="dash-metric-label"><?= h($label) ?></span><span class="dash-metric-note"><?= h($note) ?></span>
                    <?php if ($user['role'] === 'pasien'): ?>
                        </a>
                    <?php else: ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>
        <nav class="tabs dashboard-tabs" aria-label="Navigasi dashboard">
            <?php foreach ($tabs as $tabName): ?>
                <a class="<?= $tab === $tabName ? 'on' : '' ?>" href="index.php?page=dashboard&amp;tab=<?= rawurlencode($tabName) ?>"><?= h($tabName) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="dash-section-head">
            <div><span class="dash-section-kicker">RUANG KERJA</span><h2><?= h($tab) ?></h2><p><?= h($sectionDescriptions[$tab] ?? '') ?></p></div>
            <span class="dash-section-mark"><?= h($metricIcon) ?></span>
        </div>
        <div class="dash-content">
            <?php if ($user['role'] === 'pasien'): ?>
                <?php require __DIR__ . '/dashboard/patient.php'; ?>
            <?php elseif (in_array($user['role'], ['dokter', 'apoteker', 'ojek'], true)): ?>
                <?php if ($user['role'] === 'dokter'): ?>
                    <?php require __DIR__ . '/dashboard/consultations.php'; ?>
                <?php elseif ($user['role'] === 'apoteker' && $tab === 'Inventaris'): ?>
                    <?php require __DIR__ . '/dashboard/inventory.php'; ?>
                <?php else: ?>
                    <?php require __DIR__ . '/dashboard/partners.php'; ?>
                <?php endif; ?>
            <?php else: ?>
                <?php require __DIR__ . '/dashboard/admin.php'; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
