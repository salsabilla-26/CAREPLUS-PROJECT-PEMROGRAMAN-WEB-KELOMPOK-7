<?php
$query = $pdo->prepare(
    'SELECT c.*, p.name AS patient_name, d.name AS doctor_name
     FROM consultations c
     JOIN users p ON p.id = c.patient_id
     JOIN users d ON d.id = c.doctor_id
     WHERE c.patient_id = ? OR c.doctor_id = ?
     ORDER BY c.updated_at DESC'
);
$query->execute([$user['id'], $user['id']]);
$consultations = $query->fetchAll();
$selectedId = filter_var($_GET['consultation'] ?? null, FILTER_VALIDATE_INT);
$selected = null;
foreach ($consultations as $consultation) {
    if ((int) $consultation['id'] === (int) $selectedId) {
        $selected = $consultation;
        break;
    }
}
$messages = [];
$prescription = null;
$prescriptionItems = [];
$prescriptionPharmacies = [];
if ($selected) {
    $query = $pdo->prepare(
        'SELECT m.body, m.created_at, u.name AS sender_name, u.id AS sender_id
         FROM messages m JOIN users u ON u.id = m.sender_id
         WHERE m.consultation_id = ? ORDER BY m.created_at, m.id'
    );
    $query->execute([$selected['id']]);
    $messages = $query->fetchAll();
    $query = $pdo->prepare('SELECT * FROM prescriptions WHERE consultation_id = ?');
    $query->execute([$selected['id']]);
    $prescription = $query->fetch() ?: null;
    if ($prescription) {
        $query = $pdo->prepare(
            'SELECT m.name, m.product_type, m.image_path
             FROM prescription_items pi JOIN medicines m ON m.id = pi.medicine_id
             WHERE pi.prescription_id = ? ORDER BY m.name'
        );
        $query->execute([$prescription['id']]);
        $prescriptionItems = $query->fetchAll();
        if ($user['role'] === 'pasien') {
            $query = $pdo->prepare(
                "SELECT u.id, u.name FROM users u
                 WHERE u.role = 'apoteker' AND u.status = 'verified'
                   AND NOT EXISTS (
                       SELECT 1
                       FROM prescription_items ri
                       JOIN medicines m ON m.id = ri.medicine_id
                       LEFT JOIN pharmacy_inventory inventory
                         ON inventory.pharmacy_id = u.id
                         AND inventory.medicine_id = ri.medicine_id
                         AND inventory.active = 1
                       WHERE ri.prescription_id = ?
                         AND (m.active = 0 OR inventory.medicine_id IS NULL OR inventory.stock < 1)
                   )
                 ORDER BY u.name"
            );
            $query->execute([$prescription['id']]);
            $prescriptionPharmacies = $query->fetchAll();
        }
    }
}
?>
<div class="consult-layout">
    <aside class="card consult-list">
        <div class="consult-list-heading"><div><span class="dash-section-kicker">RUANG KONSULTASI</span><h3>Percakapan</h3></div><span class="cart-count"><?= count($consultations) ?></span></div>
        <?php if ($consultations): ?>
            <?php foreach ($consultations as $consultation): ?>
                <?php $contactName = $user['role'] === 'pasien' ? $consultation['doctor_name'] : $consultation['patient_name']; ?>
                <a class="consult-list-item <?= $selected && (int) $selected['id'] === (int) $consultation['id'] ? 'selected' : '' ?>" href="index.php?page=dashboard&amp;tab=Konsultasi&amp;consultation=<?= (int) $consultation['id'] ?>">
                    <span class="consult-avatar"><?= h(mb_strtoupper(mb_substr($contactName, 0, 1))) ?></span>
                    <span class="consult-preview"><strong><?= h($contactName) ?></strong><small><?= h($consultation['complaint']) ?></small><span class="pill"><?= h($consultation['status']) ?></span></span>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-inline"><span>💬</span><p><?= $user['role'] === 'pasien' ? 'Pilih dokter untuk memulai konsultasi pertama Anda.' : 'Konsultasi pasien yang masuk akan muncul di sini.' ?></p></div>
        <?php endif; ?>
    </aside>
    <section class="card chat-panel">
        <?php if (!$selected): ?>
            <div class="chat-empty"><span class="chat-empty-icon">💬</span><h3><?= $consultations ? 'Pilih percakapan' : 'Konsultasi kesehatan lebih mudah' ?></h3><p><?= $consultations ? 'Buka percakapan dari daftar untuk melihat pesan dan resep.' : 'Percakapan dengan dokter tersimpan aman di satu tempat.' ?></p><?php if ($user['role'] === 'pasien'): ?><a class="btn" href="index.php?page=dashboard&amp;tab=Cari%20Dokter">Cari dokter</a><?php endif; ?></div>
        <?php else: ?>
            <?php $contactName = $user['role'] === 'pasien' ? $selected['doctor_name'] : $selected['patient_name']; ?>
            <div class="chat-heading">
                <?php if ($user['role'] === 'pasien'): ?>
                    <?php
                    $doctorQuery = $pdo->prepare('SELECT photo_path FROM users WHERE id = ?');
                    $doctorQuery->execute([$selected['doctor_id']]);
                    $doctorPhoto = $doctorQuery->fetchColumn();
                    ?>
                    <img src="<?= h($doctorPhoto ?: 'assets/doctor-andi.jpg') ?>" alt="" loading="lazy">
                <?php else: ?>
                    <span class="consult-avatar"><?= h(mb_strtoupper(mb_substr($contactName, 0, 1))) ?></span>
                <?php endif; ?>
                <div><h3><?= h($contactName) ?></h3><span><i class="dot"></i><?= h($selected['status']) ?></span></div>
            </div>
            <div class="chat-messages">
                <?php foreach ($messages as $message): ?>
                    <div class="chat-message <?= (int) $message['sender_id'] === (int) $user['id'] ? 'mine' : '' ?>">
                        <div><?= nl2br(h($message['body'])) ?></div><small><?= h($message['sender_name']) ?> · <?= h(date('H:i', strtotime($message['created_at']))) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($selected['status'] !== 'selesai'): ?>
                <form method="post" class="chat-compose">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="send_message"><input type="hidden" name="consultation_id" value="<?= (int) $selected['id'] ?>">
                    <label class="sr-only" for="chat-body">Tulis pesan</label><textarea id="chat-body" name="body" rows="2" maxlength="4000" placeholder="Tulis pesan Anda..." required></textarea>
                    <button class="btn" type="submit">Kirim</button>
                </form>
            <?php endif; ?>
            <?php if ($prescription): ?>
                <div class="prescription-panel">
                    <div><span class="dash-section-kicker">RESEP DIGITAL</span><h4><?= h($prescription['diagnosis']) ?></h4><p><?= h($prescription['instructions']) ?></p></div>
                    <div class="prescription-items">
                        <?php foreach ($prescriptionItems as $item): ?><span><img src="<?= h($item['image_path']) ?>" alt="" loading="lazy"><?= h($item['name']) ?><?= $item['product_type'] === 'resep' ? ' · Wajib resep' : '' ?></span><?php endforeach; ?>
                    </div>
                    <?php if ($user['role'] === 'pasien'): ?>
                        <?php if ($prescriptionPharmacies): ?>
                            <?php action_form_start('add_prescription_to_cart', 'Katalog Obat'); ?>
                                <input type="hidden" name="consultation_id" value="<?= (int) $selected['id'] ?>">
                                <label for="prescription-pharmacy">Pilih apotek</label>
                                <select id="prescription-pharmacy" name="pharmacy_id" required>
                                    <?php foreach ($prescriptionPharmacies as $pharmacy): ?><option value="<?= (int) $pharmacy['id'] ?>"><?= h($pharmacy['name']) ?></option><?php endforeach; ?>
                                </select>
                                <?php action_form_end('Pesan obat dari resep', 'btn s'); ?>
                        <?php else: ?>
                            <p class="dis">Belum ada apotek yang menyediakan seluruh obat pada resep ini.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php elseif ($user['role'] === 'dokter' && $selected['status'] !== 'selesai'): ?>
                <?php $prescriptionMeds = $pdo->query('SELECT id, name, product_type FROM medicines WHERE active = 1 ORDER BY name')->fetchAll(); ?>
                <form method="post" class="prescription-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="prescribe"><input type="hidden" name="consultation_id" value="<?= (int) $selected['id'] ?>">
                    <h4>Terbitkan resep digital</h4>
                    <label for="diagnosis">Diagnosis</label><input id="diagnosis" name="diagnosis" maxlength="255" required>
                    <label for="instructions">Aturan pakai</label><input id="instructions" name="instructions" maxlength="255" placeholder="Contoh: 3 kali sehari sesudah makan" required>
                    <fieldset><legend>Pilih obat</legend>
                        <div class="prescription-medicine-list">
                            <?php foreach ($prescriptionMeds as $medicine): ?>
                                <label><input type="checkbox" name="medicine_ids[]" value="<?= (int) $medicine['id'] ?>"><span><?= h($medicine['name']) ?><?= $medicine['product_type'] === 'resep' ? ' · Resep' : '' ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <button class="btn s" type="submit">Kirim resep &amp; selesaikan</button>
                </form>
            <?php endif; ?>
            <div class="dis">Konsultasi bersifat rahasia. Untuk gejala darurat, segera hubungi 119 atau kunjungi IGD terdekat.</div>
        <?php endif; ?>
    </section>
</div>
