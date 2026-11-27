<?php
declare(strict_types=1);

function post_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function handle_action(PDO $pdo, ?array $user, string $action): void
{
    switch ($action) {
        case 'login':
            $email = strtolower(post_value('email'));
            $password = post_value('password');
            $statement = $pdo->prepare('SELECT id, password_hash, status FROM users WHERE email = ? LIMIT 1');
            $statement->execute([$email]);
            $account = $statement->fetch();
            if (!$account || !password_verify($password, $account['password_hash'])) {
                throw new DomainException('Email atau password salah.');
            }
            if ($account['status'] !== 'verified') {
                throw new DomainException($account['status'] === 'pending'
                    ? 'Akun Anda menunggu verifikasi admin.'
                    : 'Pendaftaran akun ini tidak disetujui.');
            }
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $account['id'];
            set_flash('success', 'Berhasil masuk. Selamat datang di CARE+.');
            redirect_to('index.php?page=dashboard');

        case 'register':
            $name = post_value('name');
            $email = strtolower(post_value('email'));
            $password = post_value('password');
            $role = post_value('role');
            $detail = post_value('detail');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                throw new DomainException('Isi nama, email yang valid, dan password minimal 6 karakter.');
            }
            if (!in_array($role, ['pasien', 'dokter', 'apoteker', 'ojek'], true)) {
                throw new DomainException('Peran pendaftaran tidak valid.');
            }
            if ($role !== 'pasien' && $detail === '') {
                throw new DomainException('Lengkapi data pendukung untuk peran yang dipilih.');
            }
            $statement = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, status, detail)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            try {
                $statement->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                    $role === 'pasien' ? 'verified' : 'pending',
                    $detail !== '' ? $detail : null,
                ]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    throw new DomainException('Email sudah terdaftar.');
                }
                throw $exception;
            }
            set_flash('success', $role === 'pasien'
                ? 'Pendaftaran berhasil. Silakan masuk.'
                : 'Pendaftaran berhasil. Tunggu verifikasi admin sebelum masuk.');
            redirect_to('index.php?page=login');

        case 'logout':
            require_role($user, ['pasien', 'dokter', 'apoteker', 'ojek', 'admin']);
            unset($_SESSION['user_id'], $_SESSION['cart'], $_SESSION['cart_pharmacy_id']);
            session_regenerate_id(true);
            set_flash('success', 'Anda sudah keluar dari CARE+.');
            redirect_to('index.php');

        case 'start_consultation':
            $patient = require_role($user, ['pasien']);
            $doctorId = filter_var($_POST['doctor_id'] ?? null, FILTER_VALIDATE_INT);
            $complaint = post_value('complaint');
            if (!$doctorId || $complaint === '' || strlen($complaint) > 4000) {
                throw new DomainException('Pilih dokter dan tulis keluhan (maksimal 4.000 karakter).');
            }
            $doctor = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'dokter' AND status = 'verified'");
            $doctor->execute([$doctorId]);
            if (!$doctor->fetchColumn()) {
                throw new DomainException('Dokter tidak tersedia.');
            }
            $pdo->beginTransaction();
            try {
                $statement = $pdo->prepare(
                    "INSERT INTO consultations (patient_id, doctor_id, complaint) VALUES (?, ?, ?)"
                );
                $statement->execute([$patient['id'], $doctorId, $complaint]);
                $consultationId = (int) $pdo->lastInsertId();
                $message = $pdo->prepare('INSERT INTO messages (consultation_id, sender_id, body) VALUES (?, ?, ?)');
                $message->execute([$consultationId, $patient['id'], $complaint]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            set_flash('success', 'Konsultasi berhasil dibuat. Dokter akan membalas melalui ruang chat.');
            redirect_dashboard('Konsultasi');

        case 'send_message':
            $sender = require_role($user, ['pasien', 'dokter']);
            $consultationId = filter_var($_POST['consultation_id'] ?? null, FILTER_VALIDATE_INT);
            $body = post_value('body');
            if (!$consultationId || $body === '' || strlen($body) > 4000) {
                throw new DomainException('Isi pesan (maksimal 4.000 karakter).');
            }
            $statement = $pdo->prepare(
                'SELECT patient_id, doctor_id, status FROM consultations WHERE id = ?'
            );
            $statement->execute([$consultationId]);
            $consultation = $statement->fetch();
            if (!$consultation
                || !in_array((int) $sender['id'], [(int) $consultation['patient_id'], (int) $consultation['doctor_id']], true)
                || $consultation['status'] === 'selesai') {
                throw new DomainException('Percakapan tidak dapat diakses atau sudah selesai.');
            }
            $pdo->prepare('INSERT INTO messages (consultation_id, sender_id, body) VALUES (?, ?, ?)')
                ->execute([$consultationId, $sender['id'], $body]);
            if ($sender['role'] === 'dokter' && $consultation['status'] === 'menunggu') {
                $pdo->prepare("UPDATE consultations SET status = 'berlangsung' WHERE id = ?")
                    ->execute([$consultationId]);
            }
            set_flash('success', 'Pesan terkirim.');
            redirect_to('index.php?page=dashboard&tab=Konsultasi&consultation=' . $consultationId);

        case 'prescribe':
            $doctor = require_role($user, ['dokter']);
            $consultationId = filter_var($_POST['consultation_id'] ?? null, FILTER_VALIDATE_INT);
            $diagnosis = post_value('diagnosis');
            $instructions = post_value('instructions');
            $medicineIds = $_POST['medicine_ids'] ?? [];
            if (!$consultationId || $diagnosis === '' || $instructions === '' || !is_array($medicineIds) || !$medicineIds) {
                throw new DomainException('Lengkapi diagnosis, aturan pakai, dan pilih minimal satu obat.');
            }
            $statement = $pdo->prepare(
                'SELECT id FROM consultations WHERE id = ? AND doctor_id = ? AND status <> \'selesai\''
            );
            $statement->execute([$consultationId, $doctor['id']]);
            if (!$statement->fetchColumn()) {
                throw new DomainException('Konsultasi tidak ditemukan atau sudah selesai.');
            }
            $ids = array_values(array_unique(array_filter(array_map('intval', $medicineIds))));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $available = $pdo->prepare(
                "SELECT id FROM medicines WHERE id IN ({$placeholders}) AND active = 1"
            );
            $available->execute($ids);
            $validIds = array_map('intval', $available->fetchAll(PDO::FETCH_COLUMN));
            if (count($validIds) !== count($ids)) {
                throw new DomainException('Salah satu obat yang dipilih tidak tersedia.');
            }
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO prescriptions (consultation_id, diagnosis, instructions) VALUES (?, ?, ?)')
                    ->execute([$consultationId, $diagnosis, $instructions]);
                $prescriptionId = (int) $pdo->lastInsertId();
                $item = $pdo->prepare('INSERT INTO prescription_items (prescription_id, medicine_id) VALUES (?, ?)');
                foreach ($validIds as $medicineId) {
                    $item->execute([$prescriptionId, $medicineId]);
                }
                $pdo->prepare("UPDATE consultations SET status = 'selesai' WHERE id = ?")
                    ->execute([$consultationId]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            set_flash('success', 'Resep digital sudah diterbitkan.');
            redirect_to('index.php?page=dashboard&tab=Konsultasi&consultation=' . $consultationId);

        case 'add_to_cart':
            require_role($user, ['pasien']);
            $medicineId = filter_var($_POST['medicine_id'] ?? null, FILTER_VALIDATE_INT);
            $pharmacyId = filter_var($_POST['pharmacy_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$medicineId || !$pharmacyId) {
                throw new DomainException('Obat atau apotek yang dipilih tidak valid.');
            }
            if (!empty($_SESSION['cart'])
                && (int) ($_SESSION['cart_pharmacy_id'] ?? 0) !== $pharmacyId) {
                throw new DomainException('Keranjang hanya dapat berisi obat dari satu apotek. Kosongkan keranjang sebelum berpindah apotek.');
            }
            $statement = $pdo->prepare(
                "SELECT pi.stock, m.product_type FROM pharmacy_inventory pi
                 JOIN medicines m ON m.id = pi.medicine_id AND m.active = 1
                 JOIN users pharmacy ON pharmacy.id = pi.pharmacy_id
                   AND pharmacy.role = 'apoteker' AND pharmacy.status = 'verified'
                 WHERE pi.medicine_id = ? AND pi.pharmacy_id = ? AND pi.active = 1"
            );
            $statement->execute([$medicineId, $pharmacyId]);
            $medicine = $statement->fetch();
            if (!$medicineId || !$medicine || (int) $medicine['stock'] < 1) {
                throw new DomainException('Obat sedang tidak tersedia.');
            }
            if ($medicine['product_type'] === 'resep') {
                throw new DomainException('Produk ini memerlukan resep dokter. Minta resep melalui konsultasi terlebih dahulu.');
            }
            $_SESSION['cart'] ??= [];
            $count = (int) ($_SESSION['cart'][$medicineId] ?? 0);
            if ($count >= (int) $medicine['stock']) {
                throw new DomainException('Jumlah di keranjang melebihi stok yang tersedia.');
            }
            $_SESSION['cart_pharmacy_id'] = $pharmacyId;
            $_SESSION['cart'][$medicineId] = $count + 1;
            set_flash('success', 'Obat ditambahkan ke keranjang.');
            redirect_to('index.php?page=dashboard&tab=Katalog Obat');

        case 'add_prescription_to_cart':
            $patient = require_role($user, ['pasien']);
            $consultationId = filter_var($_POST['consultation_id'] ?? null, FILTER_VALIDATE_INT);
            $pharmacyId = filter_var($_POST['pharmacy_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$consultationId || !$pharmacyId) {
                throw new DomainException('Konsultasi atau apotek yang dipilih tidak valid.');
            }
            $pharmacy = $pdo->prepare(
                "SELECT id FROM users WHERE id = ? AND role = 'apoteker' AND status = 'verified'"
            );
            $pharmacy->execute([$pharmacyId]);
            if (!$pharmacy->fetchColumn()) {
                throw new DomainException('Apotek yang dipilih tidak tersedia.');
            }
            $statement = $pdo->prepare(
                "SELECT pi.medicine_id, m.active AS medicine_active, inventory.stock
                 FROM consultations c
                 JOIN prescriptions p ON p.consultation_id = c.id
                 JOIN prescription_items pi ON pi.prescription_id = p.id
                 JOIN medicines m ON m.id = pi.medicine_id
                 LEFT JOIN pharmacy_inventory inventory
                   ON inventory.medicine_id = pi.medicine_id
                   AND inventory.pharmacy_id = ? AND inventory.active = 1
                 WHERE c.id = ? AND c.patient_id = ? AND c.status = 'selesai'"
            );
            $statement->execute([$pharmacyId, $consultationId, $patient['id']]);
            $items = $statement->fetchAll();
            if (!$items) {
                throw new DomainException('Resep yang dapat dipesan tidak ditemukan.');
            }
            foreach ($items as $item) {
                if (!(int) $item['medicine_active'] || $item['stock'] === null || (int) $item['stock'] < 1) {
                    throw new DomainException('Apotek yang dipilih belum menyediakan semua obat pada resep.');
                }
            }
            if (!empty($_SESSION['cart'])
                && (int) ($_SESSION['cart_pharmacy_id'] ?? 0) !== $pharmacyId) {
                throw new DomainException('Keranjang hanya dapat berisi obat dari satu apotek. Kosongkan keranjang sebelum berpindah apotek.');
            }
            foreach ($items as $item) {
                $medicineId = (int) $item['medicine_id'];
                if ((int) ($_SESSION['cart'][$medicineId] ?? 0) + 1 > (int) $item['stock']) {
                    throw new DomainException('Jumlah salah satu obat resep melebihi stok apotek.');
                }
            }
            $_SESSION['cart'] ??= [];
            $_SESSION['cart_pharmacy_id'] = $pharmacyId;
            foreach ($items as $item) {
                $medicineId = (int) $item['medicine_id'];
                $_SESSION['cart'][$medicineId] = (int) ($_SESSION['cart'][$medicineId] ?? 0) + 1;
            }
            set_flash('success', 'Obat dari resep dimasukkan ke keranjang.');
            redirect_to('index.php?page=dashboard&tab=Katalog Obat');

        case 'remove_from_cart':
            require_role($user, ['pasien']);
            $medicineId = filter_var($_POST['medicine_id'] ?? null, FILTER_VALIDATE_INT);
            if ($medicineId) {
                unset($_SESSION['cart'][$medicineId]);
            }
            if (empty($_SESSION['cart'])) {
                unset($_SESSION['cart'], $_SESSION['cart_pharmacy_id']);
            }
            redirect_to('index.php?page=dashboard&tab=Katalog Obat');

        case 'clear_cart':
            require_role($user, ['pasien']);
            unset($_SESSION['cart'], $_SESSION['cart_pharmacy_id']);
            set_flash('success', 'Keranjang dikosongkan.');
            redirect_to('index.php?page=dashboard&tab=Katalog Obat');

        case 'create_order':
            $patient = require_role($user, ['pasien']);
            $cart = $_SESSION['cart'] ?? [];
            $address = post_value('address');
            $pharmacyId = filter_var($_SESSION['cart_pharmacy_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$cart || $address === '' || strlen($address) > 1000 || !$pharmacyId) {
                throw new DomainException('Keranjang, apotek, dan alamat pengiriman harus diisi.');
            }
            $pharmacy = $pdo->prepare(
                "SELECT id FROM users WHERE id = ? AND role = 'apoteker' AND status = 'verified'"
            );
            $pharmacy->execute([$pharmacyId]);
            if (!$pharmacy->fetchColumn()) {
                throw new DomainException('Pilih apotek mitra yang tersedia.');
            }
            $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
            if (!$ids) {
                throw new DomainException('Keranjang tidak berisi obat yang valid.');
            }
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->beginTransaction();
            try {
                $statement = $pdo->prepare(
                    "SELECT pi.medicine_id AS id, pi.price, pi.stock
                     FROM pharmacy_inventory pi
                     JOIN medicines m ON m.id = pi.medicine_id AND m.active = 1
                     WHERE pi.pharmacy_id = ? AND pi.medicine_id IN ({$placeholders})
                       AND pi.active = 1 FOR UPDATE"
                );
                $statement->execute(array_merge([$pharmacyId], $ids));
                $medicines = [];
                foreach ($statement->fetchAll() as $medicine) {
                    $medicines[(int) $medicine['id']] = $medicine;
                }
                if (count($medicines) !== count($ids)) {
                    throw new DomainException('Salah satu obat tidak lagi tersedia di apotek pilihan Anda.');
                }
                $total = 0;
                foreach ($ids as $id) {
                    $quantity = (int) ($cart[$id] ?? 0);
                    if ($quantity < 1 || $quantity > (int) $medicines[$id]['stock']) {
                        throw new DomainException('Stok salah satu obat berubah. Periksa kembali keranjang Anda.');
                    }
                    $total += $quantity * (int) $medicines[$id]['price'];
                }
                $pdo->prepare(
                    "INSERT INTO orders (patient_id, pharmacy_id, address, total) VALUES (?, ?, ?, ?)"
                )->execute([$patient['id'], $pharmacyId, $address, $total]);
                $orderId = (int) $pdo->lastInsertId();
                $item = $pdo->prepare(
                    'INSERT INTO order_items (order_id, medicine_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
                );
                $stockUpdate = $pdo->prepare(
                    'UPDATE pharmacy_inventory SET stock = stock - ?
                     WHERE pharmacy_id = ? AND medicine_id = ? AND active = 1 AND stock >= ?'
                );
                foreach ($ids as $id) {
                    $quantity = (int) $cart[$id];
                    $stockUpdate->execute([$quantity, $pharmacyId, $id, $quantity]);
                    if ($stockUpdate->rowCount() !== 1) {
                        throw new DomainException('Stok salah satu obat baru saja habis.');
                    }
                    $item->execute([$orderId, $id, $quantity, $medicines[$id]['price']]);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            unset($_SESSION['cart'], $_SESSION['cart_pharmacy_id']);
            set_flash('success', 'Pesanan dibuat. Selesaikan pembayaran simulasi dari halaman pesanan.');
            redirect_dashboard('Pesanan');

        case 'mark_order_paid':
            $patient = require_role($user, ['pasien']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            $statement = $pdo->prepare(
                "UPDATE orders SET payment_status = 'lunas', paid_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND patient_id = ? AND payment_status = 'belum_bayar' AND status = 'diproses'"
            );
            $statement->execute([$orderId, $patient['id']]);
            if (!$orderId || $statement->rowCount() !== 1) {
                throw new DomainException('Pesanan tidak ditemukan atau pembayarannya sudah diproses.');
            }
            set_flash('success', 'Pembayaran simulasi berhasil dikonfirmasi.');
            redirect_dashboard('Pesanan');

        case 'mark_order_ready':
            $pharmacy = require_role($user, ['apoteker']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            $statement = $pdo->prepare(
                "UPDATE orders SET status = 'siap_diantar'
                 WHERE id = ? AND pharmacy_id = ? AND status = 'diproses' AND payment_status = 'lunas'"
            );
            $statement->execute([$orderId, $pharmacy['id']]);
            if (!$orderId || $statement->rowCount() !== 1) {
                throw new DomainException('Pesanan tidak ditemukan atau sudah berubah status.');
            }
            set_flash('success', 'Pesanan ditandai siap diantar.');
            redirect_dashboard('Pesanan');

        case 'claim_order':
            $driver = require_role($user, ['ojek']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$orderId) {
                throw new DomainException('Pesanan tidak valid.');
            }
            $statement = $pdo->prepare(
                "UPDATE orders SET driver_id = ?, status = 'dalam_perjalanan'
                 WHERE id = ? AND status = 'siap_diantar' AND driver_id IS NULL
                   AND payment_status = 'lunas'"
            );
            $statement->execute([$driver['id'], $orderId]);
            if ($statement->rowCount() !== 1) {
                throw new DomainException('Pesanan ini sudah diambil mitra lain atau tidak lagi tersedia.');
            }
            set_flash('success', 'Pesanan berhasil diambil. Selamat mengantar!');
            redirect_dashboard('Pengantaran');

        case 'complete_order':
            $driver = require_role($user, ['ojek']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            $statement = $pdo->prepare(
                "UPDATE orders SET status = 'selesai' WHERE id = ? AND driver_id = ? AND status = 'dalam_perjalanan'"
            );
            $statement->execute([$orderId, $driver['id']]);
            if (!$orderId || $statement->rowCount() !== 1) {
                throw new DomainException('Pengantaran tidak ditemukan atau sudah selesai.');
            }
            set_flash('success', 'Pengantaran berhasil diselesaikan.');
            redirect_dashboard('Pengantaran');

        case 'save_bmi':
            $patient = require_role($user, ['pasien']);
            $height = filter_var($_POST['height_cm'] ?? null, FILTER_VALIDATE_FLOAT);
            $weight = filter_var($_POST['weight_kg'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($height === false || $weight === false || $height < 50 || $height > 260 || $weight < 5 || $weight > 350) {
                throw new DomainException('Masukkan tinggi 50–260 cm dan berat 5–350 kg.');
            }
            $bmi = round($weight / (($height / 100) ** 2), 1);
            $category = $bmi < 18.5 ? 'Berat kurang' : ($bmi < 25 ? 'Normal' : ($bmi < 30 ? 'Berat berlebih' : 'Obesitas'));
            $pdo->prepare(
                'INSERT INTO bmi_records (patient_id, height_cm, weight_kg, bmi, category) VALUES (?, ?, ?, ?, ?)'
            )->execute([$patient['id'], $height, $weight, $bmi, $category]);
            set_flash('success', 'Hasil BMI tersimpan. Ini bukan diagnosis medis.');
            redirect_dashboard('BMI');

        case 'verify_user':
            require_role($user, ['admin']);
            $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            $decision = post_value('decision');
            if (!$userId || !in_array($decision, ['verified', 'rejected'], true)) {
                throw new DomainException('Keputusan verifikasi tidak valid.');
            }
            $statement = $pdo->prepare(
                "UPDATE users SET status = ? WHERE id = ? AND role IN ('dokter', 'apoteker', 'ojek') AND status = 'pending'"
            );
            $statement->execute([$decision, $userId]);
            if ($statement->rowCount() !== 1) {
                throw new DomainException('Akun tidak ditemukan atau sudah diverifikasi.');
            }
            set_flash('success', $decision === 'verified' ? 'Akun mitra disetujui.' : 'Pendaftaran mitra ditolak.');
            redirect_dashboard('Verifikasi');

        case 'create_medicine':
            require_role($user, ['admin']);
            $name = post_value('name');
            $category = post_value('category');
            $productType = post_value('product_type');
            $description = post_value('description');
            $keywords = post_value('keywords');
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT);
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            $imagePath = post_value('image_path');
            if ($name === '' || mb_strlen($name) > 150
                || $category === '' || mb_strlen($category) > 100
                || !in_array($productType, ['bebas', 'resep'], true)
                || $description === '' || mb_strlen($description) > 255
                || mb_strlen($keywords) > 255
                || $price === false || $price < 1
                || $stock === false || $stock < 0
                || !array_key_exists($imagePath, medicine_image_options())) {
                throw new DomainException('Periksa kembali nama, kategori, deskripsi, harga, stok, jenis resep, dan foto obat.');
            }
            $pdo->prepare(
                'INSERT INTO medicines (name, category, product_type, description, keywords, price, stock, image_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$name, $category, $productType, $description, $keywords, $price, $stock, $imagePath]);
            set_flash('success', 'Obat master berhasil ditambahkan. Apoteker dapat memasukkannya ke inventaris apotek masing-masing.');
            redirect_dashboard('Data CARE+');

        case 'delete_medicine':
            require_role($user, ['admin']);
            $medicineId = filter_var($_POST['medicine_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$medicineId || $medicineId < 1) {
                throw new DomainException('Obat yang dipilih tidak valid.');
            }
            $statement = $pdo->prepare('UPDATE medicines SET active = 0 WHERE id = ? AND active = 1');
            $statement->execute([$medicineId]);
            if ($statement->rowCount() !== 1) {
                throw new DomainException('Obat tidak ditemukan atau sudah dihapus dari katalog.');
            }
            $pdo->prepare('UPDATE pharmacy_inventory SET active = 0 WHERE medicine_id = ?')
                ->execute([$medicineId]);
            set_flash('success', 'Obat dihapus dari katalog. Data pada riwayat pesanan dan resep tetap tersimpan.');
            redirect_dashboard('Data CARE+');

        case 'save_inventory':
            $pharmacy = require_role($user, ['apoteker']);
            $medicineId = filter_var($_POST['medicine_id'] ?? null, FILTER_VALIDATE_INT);
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT);
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            $active = filter_var($_POST['active'] ?? '0', FILTER_VALIDATE_INT);
            if (!$medicineId || $price === false || $price < 1 || $stock === false || $stock < 0
                || !in_array($active, [0, 1], true)) {
                throw new DomainException('Periksa kembali harga, stok, dan status ketersediaan obat.');
            }
            $medicine = $pdo->prepare('SELECT id FROM medicines WHERE id = ? AND active = 1');
            $medicine->execute([$medicineId]);
            if (!$medicine->fetchColumn()) {
                throw new DomainException('Obat master tidak ditemukan atau sudah dinonaktifkan admin.');
            }
            $pdo->prepare(
                'INSERT INTO pharmacy_inventory (pharmacy_id, medicine_id, price, stock, active)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE price = VALUES(price), stock = VALUES(stock), active = VALUES(active)'
            )->execute([$pharmacy['id'], $medicineId, $price, $stock, $active]);
            set_flash('success', $active
                ? 'Inventaris apotek berhasil disimpan.'
                : 'Obat dinonaktifkan dari katalog apotek Anda.');
            redirect_dashboard('Inventaris');
    }

    throw new DomainException('Aksi tidak dikenali.');
}
