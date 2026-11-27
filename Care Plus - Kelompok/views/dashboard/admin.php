<?php if ($tab === 'Verifikasi'): ?>
    <?php
    $pending = $pdo->query(
        "SELECT id, name, email, role, detail, created_at FROM users
         WHERE status = 'pending' ORDER BY created_at"
    )->fetchAll();
    ?>
    <?php if ($pending): ?>
        <div class="verification-list">
            <?php foreach ($pending as $account): ?>
                <article class="card verification-card">
                    <div class="verification-avatar"><?= h(mb_strtoupper(mb_substr($account['name'], 0, 1))) ?></div>
                    <div class="verification-info"><span class="dash-section-kicker"><?= h(role_name($account['role'])) ?></span><h3><?= h($account['name']) ?></h3><p><?= h($account['email']) ?></p><small><?= h($account['detail'] ?: 'Data pendukung belum diisi') ?> · <?= h(date('d M Y', strtotime($account['created_at']))) ?></small></div>
                    <div class="verification-actions">
                        <?php action_form_start('verify_user', $tab); ?><input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>"><input type="hidden" name="decision" value="verified"><?php action_form_end('Setujui', 'btn s'); ?>
                        <?php action_form_start('verify_user', $tab); ?><input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>"><input type="hidden" name="decision" value="rejected"><?php action_form_end('Tolak', 'btn s o'); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-panel"><div class="empty-panel-icon">✓</div><div><span class="dash-section-kicker">VERIFIKASI MITRA</span><h3>Tidak ada pendaftaran yang menunggu.</h3><p>Pendaftaran mitra baru akan muncul di sini untuk ditinjau.</p></div></div>
    <?php endif; ?>

<?php elseif ($tab === 'Data CARE+'): ?>
        <?php
        $directoryRoles = [
            'dokter' => 'Dokter',
            'pasien' => 'Pasien',
            'ojek' => 'Mitra pengantaran',
        ];
        $directoryUsers = [];
        $directoryStatement = $pdo->prepare(
            'SELECT name, email, status, detail, photo_path, created_at
             FROM users WHERE role = ? ORDER BY name'
        );
        foreach ($directoryRoles as $role => $label) {
            $directoryStatement->execute([$role]);
            $directoryUsers[$role] = $directoryStatement->fetchAll();
        }
        $directoryMedicines = $pdo->query(
            'SELECT m.id, m.name, m.category, m.product_type, m.price, m.stock, m.image_path, m.active,
                    (SELECT COUNT(*) FROM pharmacy_inventory inventory
                     WHERE inventory.medicine_id = m.id AND inventory.active = 1) AS pharmacy_count
             FROM medicines m ORDER BY m.category, m.name'
        )->fetchAll();
        $medicineImageOptions = medicine_image_options();
        $userStatusLabels = [
            'verified' => 'Terverifikasi',
            'pending' => 'Menunggu verifikasi',
            'rejected' => 'Ditolak',
        ];
        ?>
        <div class="admin-directory">
            <?php foreach ($directoryRoles as $role => $label): ?>
                <?php $accounts = $directoryUsers[$role]; ?>
                <section class="card admin-directory-section">
                    <div class="admin-data-heading">
                        <div><span class="dash-section-kicker">DIREKTORI PENGGUNA</span><h3><?= h($label) ?></h3></div>
                        <span class="cart-count"><?= count($accounts) ?></span>
                    </div>
                    <?php if ($accounts): ?>
                        <div class="admin-user-table-wrap">
                            <table class="admin-user-table">
                                <thead><tr><th>Nama</th><th>Email</th><th>Detail</th><th>Status</th><th>Terdaftar</th></tr></thead>
                                <tbody>
                                    <?php foreach ($accounts as $account): ?>
                                        <tr>
                                            <td><div class="admin-user-name">
                                                <?php if ($account['photo_path']): ?>
                                                    <img src="<?= h($account['photo_path']) ?>" alt="" loading="lazy">
                                                <?php else: ?>
                                                    <span class="admin-user-avatar"><?= h(mb_strtoupper(mb_substr($account['name'], 0, 1))) ?></span>
                                                <?php endif; ?>
                                                <strong><?= h($account['name']) ?></strong>
                                            </div></td>
                                            <td><?= h($account['email']) ?></td>
                                            <td><?= h($account['detail'] ?: '—') ?></td>
                                            <td><span class="admin-status status-<?= h($account['status']) ?>"><?= h($userStatusLabels[$account['status']] ?? 'Tidak diketahui') ?></span></td>
                                            <td><?= h(date('d M Y', strtotime($account['created_at']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="admin-directory-empty">Belum ada data <?= h(strtolower($label)) ?>.</p>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

            <details class="card admin-medicine-create">
                <summary>
                    <span><strong>Tambah obat baru</strong><small>Lengkapi detail produk dan pilih foto referensi katalog.</small></span>
                    <span class="admin-add-mark" aria-hidden="true">+</span>
                </summary>
                <form method="post" class="admin-medicine-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_medicine">
                    <input type="hidden" name="return_tab" value="<?= h($tab) ?>">
                    <div><label for="medicine-name">Nama obat</label><input id="medicine-name" name="name" maxlength="150" required></div>
                    <div><label for="medicine-category">Kategori</label><input id="medicine-category" name="category" maxlength="100" placeholder="Contoh: Demam & nyeri" required></div>
                    <div><label for="medicine-type">Jenis obat</label><select id="medicine-type" name="product_type" required><option value="bebas">Obat bebas</option><option value="resep">Wajib resep</option></select></div>
                    <div class="admin-medicine-number-fields">
                        <div><label for="medicine-price">Harga acuan (Rp)</label><input id="medicine-price" name="price" type="number" min="1" step="1" required></div>
                        <div><label for="medicine-stock">Stok acuan</label><input id="medicine-stock" name="stock" type="number" min="0" step="1" value="0" required></div>
                    </div>
                    <div class="admin-medicine-form-wide"><label for="medicine-description">Deskripsi</label><textarea id="medicine-description" name="description" maxlength="255" rows="2" required></textarea></div>
                    <div class="admin-medicine-form-wide"><label for="medicine-keywords">Kata kunci pencarian <span class="mut">(opsional)</span></label><input id="medicine-keywords" name="keywords" maxlength="255" placeholder="Contoh: demam, sakit kepala"></div>
                    <div class="admin-medicine-form-wide"><label for="medicine-image">Foto referensi</label><select id="medicine-image" name="image_path" required><?php foreach ($medicineImageOptions as $imagePath => $imageLabel): ?><option value="<?= h($imagePath) ?>"><?= h($imageLabel) ?></option><?php endforeach; ?></select><small class="admin-medicine-form-note">Foto bersifat generik dan tidak menunjukkan merek obat tertentu.</small></div>
                    <small class="admin-medicine-form-note admin-medicine-form-wide">Harga dan stok acuan hanya untuk referensi. Setiap apoteker mengatur inventaris tokonya sendiri.</small>
                    <button class="btn admin-medicine-submit" type="submit">Simpan obat master</button>
                </form>
            </details>

            <section class="card admin-directory-section">
                <div class="admin-data-heading">
                    <div><span class="dash-section-kicker">INVENTARIS APOTEK</span><h3>Katalog obat</h3></div>
                    <span class="cart-count"><?= count($directoryMedicines) ?></span>
                </div>
                <?php if ($directoryMedicines): ?>
                    <div class="admin-medicine-grid">
                        <?php foreach ($directoryMedicines as $medicine): ?>
                            <article class="admin-medicine-card">
                                <div class="admin-medicine-photo"><img src="<?= h($medicine['image_path']) ?>" alt="Foto referensi produk <?= h($medicine['name']) ?>" loading="lazy"></div>
                                <div class="admin-medicine-info">
                                    <span class="product-category"><?= h($medicine['category']) ?></span>
                                    <h4><?= h($medicine['name']) ?></h4>
                                    <div class="admin-medicine-meta"><strong><?= h(rupiah($medicine['price'])) ?> harga acuan</strong><span><?= (int) $medicine['pharmacy_count'] ?> apotek</span></div>
                                    <div class="admin-medicine-meta">
                                        <span class="pill <?= $medicine['product_type'] === 'resep' ? 'pill-rx' : '' ?>"><?= $medicine['product_type'] === 'resep' ? 'Wajib resep' : 'Obat bebas' ?></span>
                                        <span class="admin-status <?= (int) $medicine['active'] === 1 ? 'status-verified' : 'status-rejected' ?>"><?= (int) $medicine['active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                                    </div>
                                    <?php if ((int) $medicine['active'] === 1): ?>
                                        <form method="post" class="admin-medicine-delete" onsubmit="return confirm('Hapus obat ini dari katalog? Riwayat pesanan dan resep tetap disimpan.')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_medicine">
                                            <input type="hidden" name="return_tab" value="<?= h($tab) ?>">
                                            <input type="hidden" name="medicine_id" value="<?= (int) $medicine['id'] ?>">
                                            <button class="btn s o" type="submit">Hapus dari katalog</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="admin-directory-empty">Belum ada produk obat di katalog.</p>
                <?php endif; ?>
            </section>
        </div>

<?php else: ?>
    <?php
    $stats = [
        ['Pasien', "SELECT COUNT(*) FROM users WHERE role = 'pasien'"],
        ['Dokter', "SELECT COUNT(*) FROM users WHERE role = 'dokter' AND status = 'verified'"],
        ['Apoteker', "SELECT COUNT(*) FROM users WHERE role = 'apoteker' AND status = 'verified'"],
        ['Mitra pengantaran', "SELECT COUNT(*) FROM users WHERE role = 'ojek' AND status = 'verified'"],
        ['Konsultasi', 'SELECT COUNT(*) FROM consultations'],
        ['Pesanan', 'SELECT COUNT(*) FROM orders'],
        ['Pesanan selesai', "SELECT COUNT(*) FROM orders WHERE status = 'selesai'"],
        ['Produk katalog', 'SELECT COUNT(*) FROM medicines WHERE active = 1'],
    ];
    ?>
    <div class="stats-grid">
        <?php foreach ($stats as [$label, $sql]): ?>
            <?php $value = (int) $pdo->query($sql)->fetchColumn(); ?>
            <article class="card stat-card"><span><?= h($label) ?></span><strong><?= $value ?></strong><small>Data tersimpan di database CARE+</small></article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
