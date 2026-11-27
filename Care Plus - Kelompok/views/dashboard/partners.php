<?php if ($user['role'] === 'apoteker'): ?>
    <?php
    $statement = $pdo->prepare(
        'SELECT o.*, p.name AS patient_name, a.name AS pharmacy_name, d.name AS driver_name
         FROM orders o
         JOIN users p ON p.id = o.patient_id
         JOIN users a ON a.id = o.pharmacy_id
         LEFT JOIN users d ON d.id = o.driver_id
         WHERE o.pharmacy_id = ? ORDER BY o.created_at DESC'
    );
    $statement->execute([$user['id']]);
    $orders = $statement->fetchAll();
    ?>
    <?php if ($orders): ?>
        <div class="order-list"><?php foreach ($orders as $order): ?><?= render_order_card($pdo, $order, $user, $tab) ?><?php endforeach; ?></div>
    <?php else: ?>
        <div class="empty-panel"><img src="assets/delivery-order.svg" alt="" loading="lazy"><div><span class="dash-section-kicker">PESANAN APOTEK</span><h3>Pesanan baru akan tampil di sini.</h3><p>Setelah pasien membuat pesanan, periksa ketersediaan obat lalu tandai siap diantar.</p></div></div>
    <?php endif; ?>

<?php else: ?>
    <?php
    $statement = $pdo->prepare(
        "SELECT o.*, p.name AS patient_name, a.name AS pharmacy_name, d.name AS driver_name
         FROM orders o
         JOIN users p ON p.id = o.patient_id
         JOIN users a ON a.id = o.pharmacy_id
         LEFT JOIN users d ON d.id = o.driver_id
         WHERE o.payment_status = 'lunas'
           AND ((o.status = 'siap_diantar' AND o.driver_id IS NULL) OR o.driver_id = ?)
         ORDER BY o.status = 'siap_diantar' DESC, o.created_at DESC"
    );
    $statement->execute([$user['id']]);
    $orders = $statement->fetchAll();
    ?>
    <div class="delivery-banner"><img src="assets/delivery-order.svg" alt="" loading="lazy"><div><span class="dash-section-kicker">PENGANTARAN CARE+</span><h3>Pesanan obat, sampai dengan aman.</h3><p>Ambil pesanan yang siap dikirim dan tandai selesai saat sudah diterima pasien.</p></div></div>
    <?php if ($orders): ?>
        <div class="order-list"><?php foreach ($orders as $order): ?><?= render_order_card($pdo, $order, $user, $tab) ?><?php endforeach; ?></div>
    <?php else: ?>
        <div class="card empty-catalog"><span>🛵</span><h3>Belum ada pengantaran</h3><p>Pesanan yang sudah disiapkan apoteker akan muncul di halaman ini.</p></div>
    <?php endif; ?>
<?php endif; ?>
