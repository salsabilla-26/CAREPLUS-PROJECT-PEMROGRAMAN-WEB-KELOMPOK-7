<?php if ($tab === 'Cari Dokter'): ?>
    <?php
    $doctors = $pdo->query(
        "SELECT id, name, detail, photo_path FROM users
         WHERE role = 'dokter' AND status = 'verified' ORDER BY name"
    )->fetchAll();
    ?>
    <div class="doctor-grid">
        <?php foreach ($doctors as $doctor): ?>
            <article class="card doctor-card">
                <div class="doctor-photo-wrap"><img class="doctor-photo" src="<?= h($doctor['photo_path'] ?: 'assets/doctor-andi.jpg') ?>" alt="Foto <?= h($doctor['name']) ?>" loading="lazy"><span class="doctor-online"><i></i>Online</span></div>
                <div class="doctor-details">
                    <span class="dash-section-kicker">DOKTER TERVERIFIKASI</span>
                    <h3><?= h($doctor['name']) ?></h3>
                    <p><?= h($doctor['detail'] ?: 'Dokter umum') ?></p>
                    <form method="post" class="doctor-consult-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="start_consultation">
                        <input type="hidden" name="doctor_id" value="<?= (int) $doctor['id'] ?>">
                        <label for="complaint-<?= (int) $doctor['id'] ?>">Ceritakan keluhan Anda</label>
                        <textarea id="complaint-<?= (int) $doctor['id'] ?>" name="complaint" rows="3" maxlength="4000" placeholder="Contoh: Sejak kemarin saya demam..." required></textarea>
                        <button class="btn" type="submit">Mulai konsultasi</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (!$doctors): ?><div class="card empty-catalog"><span>🩺</span><h2>Dokter belum tersedia</h2><p>Silakan kembali lagi nanti.</p></div><?php endif; ?>
    <div class="dis">Konsultasi online tidak menggantikan pemeriksaan langsung. Untuk kondisi darurat, segera kunjungi IGD atau hubungi 119.</div>

<?php elseif ($tab === 'Konsultasi'): ?>
    <?php require __DIR__ . '/consultations.php'; ?>

<?php elseif ($tab === 'Katalog Obat'): ?>
    <?php
    $catalogQuery = trim((string) ($_GET['q'] ?? ''));
    if ($catalogQuery !== '' && $selectedPharmacyId) {
        $like = '%' . $catalogQuery . '%';
        $statement = $pdo->prepare(
            'SELECT m.*, inventory.price, inventory.stock, inventory.pharmacy_id, pharmacy.name AS pharmacy_name
             FROM medicines m
             JOIN pharmacy_inventory inventory ON inventory.medicine_id = m.id AND inventory.active = 1
             JOIN users pharmacy ON pharmacy.id = inventory.pharmacy_id
             WHERE m.active = 1 AND inventory.pharmacy_id = ?
               AND (m.name LIKE ? OR m.category LIKE ? OR m.description LIKE ? OR m.keywords LIKE ?)
             ORDER BY m.category, m.name'
        );
        $statement->execute([$selectedPharmacyId, $like, $like, $like, $like]);
        $catalogMedicines = $statement->fetchAll();
    } elseif ($selectedPharmacyId) {
        $statement = $pdo->prepare(
            'SELECT m.*, inventory.price, inventory.stock, inventory.pharmacy_id, pharmacy.name AS pharmacy_name
             FROM medicines m
             JOIN pharmacy_inventory inventory ON inventory.medicine_id = m.id AND inventory.active = 1
             JOIN users pharmacy ON pharmacy.id = inventory.pharmacy_id
             WHERE m.active = 1 AND inventory.pharmacy_id = ?
             ORDER BY m.category, m.name'
        );
        $statement->execute([$selectedPharmacyId]);
        $catalogMedicines = $statement->fetchAll();
    } else {
        $catalogMedicines = [];
    }
    $cart = $_SESSION['cart'] ?? [];
    $cartPharmacyId = (int) ($_SESSION['cart_pharmacy_id'] ?? 0);
    $cartProducts = [];
    $cartTotal = 0;
    $cartPharmacyName = '';
    if ($cart && $cartPharmacyId) {
        $cartIds = array_values(array_filter(array_map('intval', array_keys($cart))));
        if ($cartIds) {
            $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
            $statement = $pdo->prepare(
                "SELECT m.id, m.name, m.image_path, inventory.price, inventory.active
                 FROM pharmacy_inventory inventory
                 JOIN medicines m ON m.id = inventory.medicine_id
                 WHERE inventory.pharmacy_id = ? AND m.id IN ({$placeholders})"
            );
            $statement->execute(array_merge([$cartPharmacyId], $cartIds));
            $cartProducts = $statement->fetchAll();
            foreach ($cartProducts as $product) {
                $cartTotal += (int) $product['price'] * (int) ($cart[(int) $product['id']] ?? 0);
            }
        }
        foreach ($availablePharmacies as $pharmacy) {
            if ((int) $pharmacy['id'] === $cartPharmacyId) {
                $cartPharmacyName = $pharmacy['name'];
                break;
            }
        }
    }
    ?>
    <div class="catalog-dashboard">
        <div class="catalog-main">
            <form class="card catalog-search" method="get">
                <input type="hidden" name="page" value="dashboard"><input type="hidden" name="tab" value="Katalog Obat">
                <?php if ($availablePharmacies): ?>
                    <label class="sr-only" for="catalog-pharmacy">Pilih apotek</label>
                    <select id="catalog-pharmacy" name="pharmacy_id">
                        <?php foreach ($availablePharmacies as $pharmacy): ?>
                            <option value="<?= (int) $pharmacy['id'] ?>" <?= (int) $pharmacy['id'] === $selectedPharmacyId ? 'selected' : '' ?>><?= h($pharmacy['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <label class="sr-only" for="medicine-q">Cari nama obat atau keluhan</label>
                <input id="medicine-q" name="q" value="<?= h($catalogQuery) ?>" placeholder="Cari obat, kategori, atau keluhan">
                <button class="btn" type="submit">Cari</button>
            </form>
            <div class="catalog-toolbar"><span><?= count($catalogMedicines) ?> produk tersedia</span><span class="mut">Harga dan stok khusus apotek yang dipilih. Obat resep perlu resep dokter yang sah.</span></div>
            <?php if ($catalogMedicines): ?>
                <div class="catalog-grid">
                    <?php foreach ($catalogMedicines as $medicine): ?>
                        <?php include __DIR__ . '/../partials/product-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card empty-catalog"><span>🔎</span><h2><?= $availablePharmacies ? 'Produk belum ditemukan' : 'Belum ada apotek dengan inventaris' ?></h2><p><?= $availablePharmacies ? 'Coba kata kunci lain atau pilih apotek berbeda.' : 'Apotek mitra belum menambahkan obat ke inventarisnya.' ?></p></div>
            <?php endif; ?>
        </div>
        <aside class="card cart-panel">
            <div class="cart-title"><div><span class="dash-section-kicker">BELANJA SEHAT</span><h3>Keranjang Anda</h3></div><span class="cart-count"><?= count($cart) ?></span></div>
            <?php if ($cartProducts): ?>
                <div class="cart-pharmacy">Apotek: <strong><?= h($cartPharmacyName) ?></strong></div>
                <div class="cart-products">
                    <?php foreach ($cartProducts as $product): ?>
                        <div class="cart-item">
                            <img src="<?= h($product['image_path']) ?>" alt="" loading="lazy">
                            <div><strong><?= h($product['name']) ?></strong><span><?= (int) ($cart[(int) $product['id']] ?? 0) ?> × <?= h(rupiah($product['price'])) ?></span></div>
                            <?php action_form_start('remove_from_cart', 'Katalog Obat'); ?>
                                <input type="hidden" name="medicine_id" value="<?= (int) $product['id'] ?>">
                                <button class="cart-remove" type="submit" aria-label="Hapus <?= h($product['name']) ?>">×</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="cart-total"><span>Total sementara</span><strong><?= h(rupiah($cartTotal)) ?></strong></div>
                <?php if ($cartPharmacyName): ?>
                    <form method="post" class="checkout-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create_order">
                        <label for="address">Alamat pengiriman</label>
                        <textarea id="address" name="address" rows="3" maxlength="1000" placeholder="Alamat lengkap, kota, kode pos" required></textarea>
                        <button class="btn" type="submit">Buat pesanan</button>
                    </form>
                <?php endif; ?>
                <?php action_form_start('clear_cart', 'Katalog Obat'); ?>
                    <?php action_form_end('Kosongkan keranjang', 'btn s o'); ?>
            <?php else: ?>
                <div class="cart-empty"><span>🛍️</span><strong>Keranjang masih kosong</strong><p>Tambahkan produk dari katalog untuk mulai memesan.</p></div>
            <?php endif; ?>
            <div class="dis">Pembayaran setelah checkout adalah simulasi dan tidak memproses uang sungguhan.</div>
        </aside>
    </div>
    <div class="dis catalog-disclaimer">Informasi obat bukan pengganti diagnosis dokter. Obat resep hanya dapat dipesan melalui resep digital dari konsultasi.</div>

<?php elseif ($tab === 'Pesanan'): ?>
    <?php
    $statement = $pdo->prepare(
        'SELECT o.*, p.name AS pharmacy_name, d.name AS driver_name
         FROM orders o JOIN users p ON p.id = o.pharmacy_id
         LEFT JOIN users d ON d.id = o.driver_id
         WHERE o.patient_id = ? ORDER BY o.created_at DESC'
    );
    $statement->execute([$user['id']]);
    $orders = $statement->fetchAll();
    ?>
    <?php if ($orders): ?>
        <div class="order-list"><?php foreach ($orders as $order): ?><?= render_order_card($pdo, $order, $user, $tab) ?><?php endforeach; ?></div>
    <?php else: ?>
        <div class="empty-panel"><img src="assets/delivery-order.svg" alt="" loading="lazy"><div><span class="dash-section-kicker">BELUM ADA PESANAN</span><h3>Pesanan pertamamu dimulai dari sini.</h3><p>Jelajahi katalog obat, tambahkan produk ke keranjang, lalu pantau pengirimannya di halaman ini.</p><a class="btn" href="index.php?page=dashboard&amp;tab=Katalog%20Obat">Buka katalog obat</a></div></div>
    <?php endif; ?>

<?php elseif ($tab === 'BMI'): ?>
    <?php
    $statement = $pdo->prepare(
        'SELECT height_cm, weight_kg, bmi, category, created_at FROM bmi_records
         WHERE patient_id = ? ORDER BY created_at DESC, id DESC'
    );
    $statement->execute([$user['id']]);
    $bmiRecords = $statement->fetchAll();
    $latestBmi = $bmiRecords[0] ?? null;
    ?>
    <div class="bmi-layout">
        <div class="card bmi-calculator">
            <div class="bmi-card-heading"><div><span class="dash-section-kicker">KENALI KONDISI TUBUHMU</span><h3>Kalkulator indeks massa tubuh</h3><p>Hitung dan simpan hasil BMI untuk memantau perubahan dari waktu ke waktu.</p></div><img src="assets/bmi-scale.svg" alt="Ilustrasi timbangan BMI" loading="lazy"></div>
            <form method="post" class="bmi-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_bmi">
                <label for="height-cm">Tinggi badan (cm)</label><input id="height-cm" name="height_cm" type="number" min="50" max="260" step="0.1" placeholder="Contoh: 168" required>
                <label for="weight-kg">Berat badan (kg)</label><input id="weight-kg" name="weight_kg" type="number" min="5" max="350" step="0.1" placeholder="Contoh: 62" required>
                <button class="btn" type="submit">Hitung dan simpan BMI</button>
            </form>
            <div class="dis">Untuk usia 18 tahun ke atas. BMI adalah indikator umum, bukan diagnosis medis.</div>
        </div>
        <div class="card bmi-result">
            <?php if ($latestBmi): ?>
                <span class="dash-section-kicker">HASIL TERBARU</span><h3>Indeks massa tubuh Anda</h3>
                <div class="bmi-number"><?= h(number_format((float) $latestBmi['bmi'], 1, ',', '.')) ?></div>
                <span class="bmi-category"><?= h($latestBmi['category']) ?></span>
                <?= bmi_gauge((float) $latestBmi['bmi']) ?>
                <p class="mut">Berat <?= h(number_format((float) $latestBmi['weight_kg'], 1, ',', '.')) ?> kg · Tinggi <?= h(number_format((float) $latestBmi['height_cm'], 1, ',', '.')) ?> cm</p>
            <?php else: ?>
                <span class="dash-section-kicker">HASIL BMI</span><h3>Catatan kesehatan dimulai dari sini</h3>
                <img class="bmi-empty-art" src="assets/bmi-scale.svg" alt="Timbangan berat badan digital" loading="lazy">
                <p class="mut">Isi tinggi dan berat badan untuk melihat kategori BMI dan grafik skala.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="card bmi-history">
        <div class="table-heading"><div><span class="dash-section-kicker">RIWAYAT PENGUKURAN</span><h3>Catatan BMI</h3></div><span class="pill"><?= count($bmiRecords) ?> catatan</span></div>
        <?php if ($bmiRecords): ?>
            <div class="bmi-history-list">
                <?php foreach ($bmiRecords as $record): ?>
                    <div class="bmi-history-row"><span class="bmi-history-date"><?= h(date('d M Y', strtotime($record['created_at']))) ?></span><span><?= h(number_format((float) $record['height_cm'], 1, ',', '.')) ?> cm · <?= h(number_format((float) $record['weight_kg'], 1, ',', '.')) ?> kg</span><b><?= h(number_format((float) $record['bmi'], 1, ',', '.')) ?></b><span class="pill"><?= h($record['category']) ?></span></div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-inline"><span>📊</span><p>Hasil pengukuran yang disimpan akan muncul di sini.</p></div>
        <?php endif; ?>
    </div>
<?php endif; ?>
