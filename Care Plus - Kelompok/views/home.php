<div class="sub home-hero">
    <div class="wrap hg">
        <div class="hero-copy">
            <div class="eye"><span class="hero-pulse"></span> TEMAN SEHAT ANDA, SETIAP HARI</div>
            <h1 class="h1">Lebih mudah sehat.<br>Lebih tenang<br>bersama CARE+.</h1>
            <p class="lead">Pesan obat dari apotek mitra dan konsultasi dengan dokter, tanpa harus keluar rumah.</p>
            <div class="bt hero-actions">
                <a class="btn" href="index.php?page=catalog">Lihat katalog obat</a>
                <a class="btn o" href="<?= $user ? 'index.php?page=dashboard&tab=Cari Dokter' : 'index.php?page=login' ?>">Konsultasi dokter</a>
            </div>
            <div class="trust"><span>✓ Tenaga kesehatan terverifikasi</span><span>✓ Apotek mitra</span></div>
        </div>
        <div class="hero-promo-wrap">
            <div class="card hero-join">
                <img src="assets/bmi-scale.svg" alt="" loading="lazy">
                <div><strong>Catat kesehatanmu</strong><span>Mulai dari BMI dan kebiasaan sehat.</span></div>
                <a href="<?= $user ? 'index.php?page=dashboard&tab=BMI' : 'index.php?page=login' ?>" aria-label="Buka kalkulator BMI">→</a>
            </div>
        </div>
    </div>
</div>

<section class="sec" id="layanan">
    <div class="wrap">
        <div class="sh"><h2>Layanan yang menemani Anda</h2><p>Semua yang dibutuhkan untuk perjalanan sehat, dalam satu layanan.</p></div>
        <div class="g4 service-grid">
            <a class="card service-card" href="<?= $user ? 'index.php?page=catalog' : 'index.php?page=login' ?>"><span class="service-icon blue">🛍️</span><h3>Pesan Obat Online</h3><p>Obat dari apotek mitra, diantar ke rumah Anda.</p><span class="link">Lihat katalog →</span></a>
            <a class="card service-card" href="<?= $user ? 'index.php?page=dashboard&tab=Konsultasi' : 'index.php?page=login' ?>"><span class="service-icon purple">📄</span><h3>Resep Digital Dokter</h3><p>Tebus resep digital dengan bantuan apoteker.</p><span class="link">Buka konsultasi →</span></a>
            <a class="card service-card" href="<?= $user ? 'index.php?page=dashboard&tab=Cari Dokter' : 'index.php?page=login' ?>"><span class="service-icon mint">🩺</span><h3>Konsultasi Dokter</h3><p>Ceritakan keluhan Anda kepada dokter.</p><span class="link">Cari dokter →</span></a>
            <a class="card service-card" href="<?= $user ? 'index.php?page=dashboard&tab=Pesanan' : 'index.php?page=login' ?>"><span class="service-icon peach">🛵</span><h3>Lacak Pengiriman</h3><p>Pantau perjalanan obat hingga tiba di rumah.</p><span class="link">Lacak pesanan →</span></a>
        </div>
    </div>
</section>

<section class="sec band catalog-preview" id="catalog">
    <div class="wrap">
        <div class="sh sh-inline"><div><h2>Katalog produk kesehatan</h2><p>Pilih produk kesehatan dari apotek mitra CARE+.</p></div><a class="btn o" href="index.php?page=catalog">Lihat semua obat</a></div>
        <div class="catalog-grid">
            <?php foreach (array_slice($homeMedicines, 0, 4) as $medicine): ?>
                <?php include __DIR__ . '/partials/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="sec" id="cara">
    <div class="wrap">
        <div class="sh"><h2>Cara pesan obat</h2><p>Empat langkah sederhana. Tanpa antre, tanpa repot.</p></div>
        <div class="g4 order-steps">
            <?php foreach ([
                ['01', 'Cari obat atau konsultasi', 'Pilih produk yang dibutuhkan atau tanya dokter.'],
                ['02', 'Diperiksa apoteker', 'Apoteker memeriksa pesanan dan ketersediaan obat.'],
                ['03', 'Bayar dengan aman', 'Periksa pesanan dan alamat pengiriman Anda.'],
                ['04', 'Obat diantar ke rumah', 'Mitra mengantar pesanan dan statusnya dapat dipantau.'],
            ] as [$number, $title, $description]): ?>
                <div class="step-card"><span class="sn"><?= h($number) ?></span><h3><?= h($title) ?></h3><p><?= h($description) ?></p></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="sec band actor-section">
    <div class="wrap">
        <div class="sh"><h2>Bergabung bersama CARE+</h2><p>Platform kesehatan untuk pasien dan mitra layanan.</p></div>
        <div class="g4 actor-grid">
            <?php foreach ([
                ['Pasien', 'Cari dokter, pesan obat, dan pantau kesehatan.', 'pasien'],
                ['Dokter', 'Temani konsultasi dan terbitkan resep digital.', 'dokter'],
                ['Apoteker', 'Siapkan pesanan dan bantu pasien.', 'apoteker'],
                ['Mitra pengantaran', 'Antarkan pesanan kesehatan ke rumah.', 'ojek'],
            ] as [$title, $description, $role]): ?>
                <a class="card actor-card" href="index.php?page=register"><span class="actor-dot"></span><h3><?= h($title) ?></h3><p><?= h($description) ?></p><span class="link">Gabung sekarang →</span></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
