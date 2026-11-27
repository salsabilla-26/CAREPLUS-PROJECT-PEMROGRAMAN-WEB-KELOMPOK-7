<section class="auth-page">
    <div class="wrap">
        <div class="card auth auth-card">
            <div class="auth-mark">CARE<span>+</span></div>
            <p class="auth-eyebrow"><?= $registering ? 'BERGABUNG DENGAN CARE+' : 'SELAMAT DATANG KEMBALI' ?></p>
            <h1><?= $registering ? 'Buat akun sehatmu.' : 'Masuk ke akunmu.' ?></h1>
            <p class="mut"><?= $registering ? 'Pilih peran yang sesuai dan mulai gunakan layanan CARE+.' : 'Lanjutkan konsultasi, pantau pesanan, dan jaga kesehatanmu.' ?></p>
            <div class="tabs auth-tabs">
                <a class="<?= !$registering ? 'on' : '' ?>" href="index.php?page=login">Masuk</a>
                <a class="<?= $registering ? 'on' : '' ?>" href="index.php?page=register">Daftar</a>
            </div>
            <form method="post" class="auth-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $registering ? 'register' : 'login' ?>">
                <?php if ($registering): ?>
                    <label for="name">Nama lengkap</label>
                    <input id="name" name="name" autocomplete="name" required>
                    <label for="role">Daftar sebagai</label>
                    <select id="role" name="role" required>
                        <option value="pasien">Pasien</option>
                        <option value="dokter">Dokter</option>
                        <option value="apoteker">Apoteker / Toko Obat</option>
                        <option value="ojek">Mitra Pengantaran</option>
                    </select>
                    <label for="detail">Data pendukung (jika diminta)</label>
                    <input id="detail" name="detail" placeholder="Spesialisasi, nama apotek, atau kendaraan">
                <?php endif; ?>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" minlength="6" autocomplete="<?= $registering ? 'new-password' : 'current-password' ?>" required>
                <button class="btn auth-submit" type="submit"><?= $registering ? 'Buat akun' : 'Masuk' ?></button>
            </form>
            <?php if (!$registering): ?>
                <div class="dis demo-credentials">
                    <b>Akun demo (password: demo123)</b><br>
                    Pasien: pasien@careplus.id<br>
                    Dokter: dokter@careplus.id<br>
                    Apoteker: apotek@careplus.id<br>
                    Ojek: ojek@careplus.id<br>
                    Admin: admin@careplus.id
                </div>
            <?php else: ?>
                <div class="dis">Akun dokter, apoteker, dan mitra pengantaran perlu diverifikasi admin sebelum dapat masuk.</div>
            <?php endif; ?>
        </div>
    </div>
</section>
