<?php
$statement = $pdo->prepare(
    'SELECT m.id, m.name, m.category, m.product_type, m.description, m.image_path,
            m.price AS reference_price, m.stock AS reference_stock,
            inventory.price AS store_price, inventory.stock AS store_stock,
            inventory.active AS store_active
     FROM medicines m
     LEFT JOIN pharmacy_inventory inventory
       ON inventory.medicine_id = m.id AND inventory.pharmacy_id = ?
     WHERE m.active = 1
     ORDER BY m.category, m.name'
);
$statement->execute([$user['id']]);
$inventoryMedicines = $statement->fetchAll();
?>
<?php if ($inventoryMedicines): ?>
    <div class="inventory-grid">
        <?php foreach ($inventoryMedicines as $medicine): ?>
            <?php $inInventory = $medicine['store_price'] !== null; ?>
            <article class="card inventory-card">
                <img class="inventory-photo" src="<?= h($medicine['image_path']) ?>" alt="Foto referensi produk <?= h($medicine['name']) ?>" loading="lazy">
                <div class="inventory-details">
                    <span class="product-category"><?= h($medicine['category']) ?></span>
                    <h3><?= h($medicine['name']) ?></h3>
                    <span class="pill <?= $medicine['product_type'] === 'resep' ? 'pill-rx' : '' ?>"><?= $medicine['product_type'] === 'resep' ? 'Wajib resep' : 'Obat bebas' ?></span>
                    <p><?= h($medicine['description']) ?></p>
                    <form method="post" class="inventory-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_inventory">
                        <input type="hidden" name="return_tab" value="Inventaris">
                        <input type="hidden" name="medicine_id" value="<?= (int) $medicine['id'] ?>">
                        <div>
                            <label for="inventory-price-<?= (int) $medicine['id'] ?>">Harga apotek (Rp)</label>
                            <input id="inventory-price-<?= (int) $medicine['id'] ?>" name="price" type="number" min="1" step="1" value="<?= $inInventory ? (int) $medicine['store_price'] : (int) $medicine['reference_price'] ?>" required>
                        </div>
                        <div>
                            <label for="inventory-stock-<?= (int) $medicine['id'] ?>">Stok apotek</label>
                            <input id="inventory-stock-<?= (int) $medicine['id'] ?>" name="stock" type="number" min="0" step="1" value="<?= $inInventory ? (int) $medicine['store_stock'] : (int) $medicine['reference_stock'] ?>" required>
                        </div>
                        <label class="inventory-active">
                            <input type="checkbox" name="active" value="1" <?= !$inInventory || (int) $medicine['store_active'] === 1 ? 'checked' : '' ?>>
                            Tersedia di apotek saya
                        </label>
                        <button class="btn s" type="submit"><?= $inInventory ? 'Simpan perubahan' : 'Tambahkan ke apotek' ?></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card empty-catalog"><span>💊</span><h2>Belum ada obat master</h2><p>Obat yang ditambahkan admin akan muncul di sini untuk dimasukkan ke inventaris apotek Anda.</p></div>
<?php endif; ?>
