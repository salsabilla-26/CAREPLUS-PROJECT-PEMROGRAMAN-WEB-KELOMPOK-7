<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/demo_seed.php';
require_once __DIR__ . '/includes/actions.php';
require_once __DIR__ . '/includes/view_helpers.php';

$pdo = db_connection();
seed_demo_users($pdo);
$user = current_user($pdo);

if (isset($_SESSION['cart']) && !isset($_SESSION['cart_pharmacy_id'])) {
    unset($_SESSION['cart'], $_SESSION['cart_pharmacy_id']);
}
$availablePharmacies = $pdo->query(
    "SELECT DISTINCT u.id, u.name FROM users u
     JOIN pharmacy_inventory pi ON pi.pharmacy_id = u.id
     JOIN medicines m ON m.id = pi.medicine_id AND m.active = 1
     WHERE u.role = 'apoteker' AND u.status = 'verified' AND pi.active = 1
     ORDER BY u.name"
)->fetchAll();
$availablePharmacyIds = array_map('intval', array_column($availablePharmacies, 'id'));
$requestedPharmacyId = filter_var(
    $_GET['pharmacy_id'] ?? $_SESSION['cart_pharmacy_id'] ?? null,
    FILTER_VALIDATE_INT
);
$selectedPharmacyId = $requestedPharmacyId && in_array((int) $requestedPharmacyId, $availablePharmacyIds, true)
    ? (int) $requestedPharmacyId
    : (int) ($availablePharmacyIds[0] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_value('action');
    try {
        handle_action($pdo, $user, $action);
    } catch (DomainException $exception) {
        set_flash('error', $exception->getMessage());
        if (in_array($action, ['login', 'register'], true)) {
            redirect_to('index.php?page=' . $action);
        }
        $tab = post_value('return_tab');
        if ($tab === '') {
            $tab = [
                'start_consultation' => 'Cari Dokter',
                'send_message' => 'Konsultasi',
                'prescribe' => 'Konsultasi',
                'add_to_cart' => 'Katalog Obat',
                'add_prescription_to_cart' => 'Konsultasi',
                'remove_from_cart' => 'Katalog Obat',
                'clear_cart' => 'Katalog Obat',
                'create_order' => 'Katalog Obat',
                'mark_order_paid' => 'Pesanan',
                'mark_order_ready' => 'Pesanan',
                'claim_order' => 'Pengantaran',
                'complete_order' => 'Pengantaran',
                'save_bmi' => 'BMI',
                'verify_user' => 'Verifikasi',
                'create_medicine' => 'Data CARE+',
                'delete_medicine' => 'Data CARE+',
                'save_inventory' => 'Inventaris',
            ][$action] ?? '';
        }
        if ($user) {
            redirect_to('index.php?page=dashboard' . ($tab !== '' ? '&tab=' . rawurlencode($tab) : ''));
        }
        redirect_to('index.php?page=login');
    }
}

$page = $_GET['page'] ?? 'home';
if (!is_string($page) || !in_array($page, ['home', 'catalog', 'login', 'register', 'dashboard'], true)) {
    $page = 'home';
}
if ($page === 'dashboard' && !$user) {
    set_flash('error', 'Silakan masuk untuk membuka dashboard.');
    redirect_to('index.php?page=login');
}

$flash = take_flash();
$catalogQuery = $_GET['q'] ?? '';
$catalogQuery = is_string($catalogQuery) ? trim($catalogQuery) : '';
$homeMedicines = [];
if ($selectedPharmacyId) {
    $statement = $pdo->prepare(
        "SELECT m.*, pi.price, pi.stock, pi.pharmacy_id, u.name AS pharmacy_name
         FROM medicines m
         JOIN pharmacy_inventory pi ON pi.medicine_id = m.id AND pi.active = 1
         JOIN users u ON u.id = pi.pharmacy_id
         WHERE m.active = 1 AND pi.pharmacy_id = ?
         ORDER BY m.id LIMIT 8"
    );
    $statement->execute([$selectedPharmacyId]);
    $homeMedicines = $statement->fetchAll();
}

if ($page === 'catalog' && $catalogQuery !== '' && $selectedPharmacyId) {
    $like = '%' . $catalogQuery . '%';
    $statement = $pdo->prepare(
        'SELECT m.*, pi.price, pi.stock, pi.pharmacy_id, u.name AS pharmacy_name
         FROM medicines m
         JOIN pharmacy_inventory pi ON pi.medicine_id = m.id AND pi.active = 1
         JOIN users u ON u.id = pi.pharmacy_id
         WHERE m.active = 1 AND pi.pharmacy_id = ?
         AND (m.name LIKE ? OR m.category LIKE ? OR m.description LIKE ? OR m.keywords LIKE ?)
         ORDER BY m.category, m.name'
    );
    $statement->execute([$selectedPharmacyId, $like, $like, $like, $like]);
    $catalogMedicines = $statement->fetchAll();
} elseif ($page === 'catalog' && $selectedPharmacyId) {
    $statement = $pdo->prepare(
        "SELECT m.*, pi.price, pi.stock, pi.pharmacy_id, u.name AS pharmacy_name
         FROM medicines m
         JOIN pharmacy_inventory pi ON pi.medicine_id = m.id AND pi.active = 1
         JOIN users u ON u.id = pi.pharmacy_id
         WHERE m.active = 1 AND pi.pharmacy_id = ?
         ORDER BY m.category, m.name"
    );
    $statement->execute([$selectedPharmacyId]);
    $catalogMedicines = $statement->fetchAll();
} elseif ($page === 'catalog') {
    $catalogMedicines = [];
}

require __DIR__ . '/views/partials/header.php';
if ($page === 'login' || $page === 'register') {
    $registering = $page === 'register';
    require __DIR__ . '/views/auth.php';
} elseif ($page === 'dashboard') {
    require __DIR__ . '/views/dashboard.php';
} elseif ($page === 'catalog') {
    require __DIR__ . '/views/catalog.php';
} else {
    require __DIR__ . '/views/home.php';
}
require __DIR__ . '/views/partials/footer.php';
