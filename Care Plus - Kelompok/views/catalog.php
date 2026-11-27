<section class="sec catalog-page">
    <div class="wrap">
        <div class="catalog-heading">
            <div><span class="dash-section-kicker">APOTEK ONLINE CARE+</span><h1>Katalog obat & produk</h1><p class="mut">Pilih produk untuk melihat detail dan menambahkannya ke keranjang.</p></div>
            <?php if ($user && $user['role'] === 'pasien'): ?><a class="btn" href="index.php?page=dashboard&amp;tab=Katalog%20Obat">Buka keranjang</a><?php endif; ?>
        </div>
        <form class="card catalog-search" method="get">
            <input type="hidden" name="page" value="catalog">
            <?php if ($availablePharmacies): ?>
                <label class="sr-only" for="catalog-pharmacy">Pilih apotek</label>
                <select id="catalog-pharmacy" name="pharmacy_id">
                    <?php foreach ($availablePharmacies as $pharmacy): ?>
                        <option value="<?= (int) $pharmacy['id'] ?>" <?= (int) $pharmacy['id'] === $selectedPharmacyId ? 'selected' : '' ?>><?= h($pharmacy['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <label class="sr-only" for="catalog-q">Cari nama obat atau keluhan</label>
            <input id="catalog-q" name="q" value="<?= h($catalogQuery) ?>" placeholder="Cari nama obat, kategori, atau keluhan">
            <button class="btn" type="submit">Cari</button>
        </form>
        <div class="catalog-toolbar">
            <span><?= count($catalogMedicines) ?> produk ditemukan</span>
            <span class="mut">Harga dan stok khusus apotek yang dipilih. Obat resep hanya dapat diperoleh sesuai resep dokter.</span>
        </div>
        <?php if ($catalogMedicines): ?>
            <div class="catalog-grid">
                <?php foreach ($catalogMedicines as $medicine): ?>
                    <?php include __DIR__ . '/partials/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card empty-catalog"><span>🔎</span><h2><?= $availablePharmacies ? 'Produk belum ditemukan' : 'Belum ada apotek dengan inventaris' ?></h2><p><?= $availablePharmacies ? 'Coba kata kunci lain atau pilih apotek berbeda.' : 'Apotek mitra belum menambahkan obat ke inventarisnya.' ?></p></div>
        <?php endif; ?>
        <div class="dis catalog-disclaimer">Informasi produk bukan pengganti diagnosis dokter. Baca aturan pakai dan gunakan obat sesuai petunjuk tenaga kesehatan.</div>
    </div>
</section>
