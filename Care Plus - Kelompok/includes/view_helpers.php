<?php
declare(strict_types=1);

function medicine_image_options(): array
{
    return [
        'assets/medicine-packs.jpg' => 'Foto obat dalam kemasan blister',
        'assets/medicine-blister.jpg' => 'Foto tablet blister',
        'assets/medicine-capsules.jpg' => 'Foto kapsul obat',
        'assets/medicine-bottle.jpg' => 'Foto botol obat',
    ];
}

function medicine_card(array $medicine, ?array $user): void
{
    $prescriptionRequired = $medicine['product_type'] === 'resep';
    ?>
    <article class="card product-card">
        <div class="product-visual">
            <img src="<?= h($medicine['image_path']) ?>" alt="Foto referensi produk <?= h($medicine['name']) ?>" loading="lazy">
        </div>
        <div class="product-info">
            <span class="product-category"><?= h($medicine['category']) ?></span>
            <h3><?= h($medicine['name']) ?></h3>
            <p><?= h($medicine['description']) ?></p>
            <div class="product-bottom">
                <strong><?= h(rupiah($medicine['price'])) ?></strong>
                <span class="pill <?= $prescriptionRequired ? 'pill-rx' : '' ?>">
                    <?= $prescriptionRequired ? 'Wajib resep' : 'Obat bebas' ?>
                </span>
            </div>
            <?php if (!empty($medicine['pharmacy_name'])): ?>
                <span class="product-pharmacy">Dari <?= h($medicine['pharmacy_name']) ?></span>
            <?php endif; ?>
            <?php if ((int) $medicine['stock'] < 1): ?>
                <button class="btn s product-action" disabled>Stok habis</button>
            <?php elseif ($prescriptionRequired): ?>
                <a class="btn s o product-action" href="<?= $user ? 'index.php?page=dashboard&amp;tab=Cari%20Dokter' : 'index.php?page=login' ?>"><?= $user ? 'Konsultasi untuk resep' : 'Masuk untuk berkonsultasi' ?></a>
            <?php elseif ($user && $user['role'] === 'pasien'): ?>
                <form method="post" class="product-action">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="medicine_id" value="<?= (int) $medicine['id'] ?>">
                    <input type="hidden" name="pharmacy_id" value="<?= (int) ($medicine['pharmacy_id'] ?? 0) ?>">
                    <input type="hidden" name="return_tab" value="Katalog Obat">
                    <button class="btn s" type="submit">Tambah ke keranjang</button>
                </form>
            <?php elseif (!$user): ?>
                <a class="btn s o product-action" href="index.php?page=login">Masuk untuk pesan</a>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

function order_status_label(string $status): string
{
    return [
        'diproses' => 'Diproses apoteker',
        'siap_diantar' => 'Siap diantar',
        'dalam_perjalanan' => 'Dalam perjalanan',
        'selesai' => 'Selesai',
    ][$status] ?? 'Status tidak diketahui';
}

function order_status_index(string $status): int
{
    return [
        'diproses' => 0,
        'siap_diantar' => 1,
        'dalam_perjalanan' => 2,
        'selesai' => 3,
    ][$status] ?? 0;
}

function load_order_items(PDO $pdo, int $orderId): array
{
    $statement = $pdo->prepare(
        'SELECT oi.quantity, oi.unit_price, m.name, m.image_path
         FROM order_items oi JOIN medicines m ON m.id = oi.medicine_id
         WHERE oi.order_id = ? ORDER BY oi.id'
    );
    $statement->execute([$orderId]);
    return $statement->fetchAll();
}

function action_form_start(string $action, string $tab): void
{
    ?>
    <form method="post" class="inline-action">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= h($action) ?>">
        <input type="hidden" name="return_tab" value="<?= h($tab) ?>">
    <?php
}

function action_form_end(string $label, string $class = 'btn s'): void
{
    ?>
        <button type="submit" class="<?= h($class) ?>"><?= h($label) ?></button>
    </form>
    <?php
}

function render_order_card(PDO $pdo, array $order, array $user, string $tab): string
{
    $items = load_order_items($pdo, (int) $order['id']);
    $paymentStatus = $order['payment_status'] ?? 'lunas';
    $steps = ['Diproses apoteker', 'Siap diantar', 'Dalam perjalanan', 'Selesai'];
    $currentStep = order_status_index($order['status']);
    ob_start();
    ?>
    <article class="card order-card">
        <div class="order-heading">
            <div><span class="dash-section-kicker">PESANAN #<?= (int) $order['id'] ?></span><h3><?= h(order_status_label($order['status'])) ?></h3></div>
            <div class="order-heading-meta">
                <span class="pill order-pill"><?= h(date('d M Y', strtotime($order['created_at']))) ?></span>
                <span class="payment-badge <?= $paymentStatus === 'lunas' ? 'paid' : 'unpaid' ?>"><?= $paymentStatus === 'lunas' ? 'Lunas' : 'Belum dibayar' ?></span>
                <?php if ($paymentStatus === 'lunas' && !empty($order['paid_at'])): ?>
                    <small class="payment-paid-time">Dibayar <?= h(date('d M Y, H:i', strtotime($order['paid_at']))) ?></small>
                <?php endif; ?>
            </div>
        </div>
        <div class="order-items">
            <?php foreach ($items as $item): ?>
                <div class="order-item">
                    <img src="<?= h($item['image_path']) ?>" alt="" loading="lazy">
                    <div><strong><?= h($item['name']) ?></strong><span><?= (int) $item['quantity'] ?> × <?= h(rupiah($item['unit_price'])) ?></span></div>
                    <b><?= h(rupiah((int) $item['quantity'] * (int) $item['unit_price'])) ?></b>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="order-track" aria-label="Status <?= h(order_status_label($order['status'])) ?>">
            <?php foreach ($steps as $index => $step): ?>
                <div class="track-step <?= $index < $currentStep ? 'done' : '' ?> <?= $index === $currentStep ? 'current' : '' ?>">
                    <span><?= $index < $currentStep ? '✓' : $index + 1 ?></span><small><?= h($step) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="order-address"><img src="assets/delivery-order.svg" alt="" loading="lazy"><div><strong><?= $user['role'] === 'apoteker' ? 'Alamat tujuan' : 'Dikirim ke' ?></strong><span><?= h($order['address']) ?></span></div></div>
        <?php if ($user['role'] === 'pasien' && $paymentStatus === 'belum_bayar' && $order['status'] === 'diproses'): ?>
            <section class="demo-payment">
                <div class="demo-payment-qr">
                    <img src="assets/payment-qr-demo.svg" alt="Ilustrasi QR pembayaran simulasi">
                    <span>QR DEMO</span>
                </div>
                <div class="demo-payment-info">
                    <span class="dash-section-kicker">PEMBAYARAN SIMULASI</span>
                    <h4><?= h(rupiah($order['total'])) ?></h4>
                    <p>Ini hanya simulasi, bukan QRIS atau transaksi sungguhan. Tekan tombol setelah pembayaran demo untuk meneruskan pesanan ke apotek.</p>
                    <?php action_form_start('mark_order_paid', $tab); ?>
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <?php action_form_end('Sudah bayar', 'btn s'); ?>
                </div>
            </section>
        <?php elseif ($user['role'] === 'apoteker' && $paymentStatus !== 'lunas' && $order['status'] === 'diproses'): ?>
            <div class="payment-notice">Menunggu pasien menyelesaikan pembayaran simulasi.</div>
        <?php endif; ?>
        <div class="order-footer">
            <span>Total pembayaran</span><strong><?= h(rupiah($order['total'])) ?></strong>
        </div>
        <div class="order-partners">
            <?php if ($user['role'] === 'pasien'): ?>
                <span>Apotek: <?= h($order['pharmacy_name']) ?></span>
                <?php if ($order['driver_name']): ?><span>Mitra antar: <?= h($order['driver_name']) ?></span><?php endif; ?>
            <?php elseif ($user['role'] === 'apoteker' || $user['role'] === 'ojek'): ?>
                <span>Pasien: <?= h($order['patient_name']) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($user['role'] === 'apoteker' && $order['status'] === 'diproses' && $paymentStatus === 'lunas'): ?>
            <?php action_form_start('mark_order_ready', $tab); ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <?php action_form_end('Tandai siap diantar'); ?>
        <?php elseif ($user['role'] === 'ojek' && $order['status'] === 'siap_diantar' && !$order['driver_id']): ?>
            <?php action_form_start('claim_order', $tab); ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <?php action_form_end('Ambil pesanan', 'btn s'); ?>
        <?php elseif ($user['role'] === 'ojek' && $order['status'] === 'dalam_perjalanan'): ?>
            <?php action_form_start('complete_order', $tab); ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <?php action_form_end('Tandai pesanan selesai', 'btn s'); ?>
        <?php endif; ?>
    </article>
    <?php
    return (string) ob_get_clean();
}

function bmi_gauge(float $bmi): string
{
    $position = max(0, min(100, (($bmi - 12) / 28) * 100));
    return '<div class="bmi-gauge" aria-label="Indeks massa tubuh ' . h(number_format($bmi, 1, '.', '')) . '">' .
        '<div class="bmi-pointer" style="left:' . h(number_format($position, 1, '.', '')) . '%"><b>' .
        h(number_format($bmi, 1, ',', '.')) . '</b><span>▼</span></div>' .
        '<div class="bmi-spectrum"><i></i><i></i><i></i><i></i></div>' .
        '<div class="bmi-legend"><span>Kurus<br>&lt;18,5</span><span>Normal<br>18,5–24,9</span><span>Berlebih<br>25–29,9</span><span>Obesitas<br>≥30</span></div></div>';
}
