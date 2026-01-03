<?php
/**
 * Admin Panel - Dashboard
 * Link ve Ürün Yönetimi
 */

require_once '../config.php';

// Giriş kontrolü
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

$db = getDB();

// İşlem mesajları
$message = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);

// Ürün ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (validateCSRFToken($token)) {
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $stock = (int) ($_POST['stock'] ?? 5);

        if (!empty($title) && !empty($url)) {
            $stmt = $db->prepare("INSERT INTO products (title, url, stock) VALUES (?, ?, ?)");
            $stmt->execute([$title, $url, $stock]);
            $_SESSION['admin_message'] = ['type' => 'success', 'text' => 'Ürün başarıyla eklendi!'];
        } else {
            $_SESSION['admin_message'] = ['type' => 'error', 'text' => 'Tüm alanları doldurun!'];
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Ürün düzenleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (validateCSRFToken($token)) {
        $id = (int) ($_POST['product_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $stock = (int) ($_POST['stock'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($id > 0 && !empty($title) && !empty($url)) {
            $stmt = $db->prepare("UPDATE products SET title = ?, url = ?, stock = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$title, $url, $stock, $isActive, $id]);
            $_SESSION['admin_message'] = ['type' => 'success', 'text' => 'Ürün güncellendi!'];
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Ürün silme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (validateCSRFToken($token)) {
        $id = (int) ($_POST['product_id'] ?? 0);

        if ($id > 0) {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['admin_message'] = ['type' => 'success', 'text' => 'Ürün silindi!'];
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Sayaç artırma
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['increase_stock'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (validateCSRFToken($token)) {
        $id = (int) ($_POST['product_id'] ?? 0);

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE products SET stock = stock + 1, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Sayaç azaltma
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decrease_stock'])) {
    $token = $_POST['csrf_token'] ?? '';

    if (validateCSRFToken($token)) {
        $id = (int) ($_POST['product_id'] ?? 0);

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE products SET stock = CASE WHEN stock > 0 THEN stock - 1 ELSE 0 END, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$id]);
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Tüm ürünleri getir
$stmt = $db->query("SELECT * FROM products ORDER BY created_at DESC");
$products = $stmt->fetchAll();

// İstatistikler
$totalProducts = count($products);
$activeProducts = count(array_filter($products, fn($p) => $p['is_active']));
$totalStock = array_sum(array_column($products, 'stock'));

$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | Influencer Links</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #818cf8;
            --secondary: #ec4899;
            --accent: #f59e0b;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #0f172a;
            --dark-light: #1e293b;
            --dark-lighter: #334155;
            --gray: #64748b;
            --gray-light: #94a3b8;
            --light: #f8fafc;
            --white: #ffffff;
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --gradient-4: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--dark);
            min-height: 100vh;
            color: var(--light);
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: 280px;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: var(--gradient-1);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .logo-text {
            font-size: 1.4rem;
            font-weight: 700;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-menu {
            flex: 1;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            color: var(--gray-light);
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }

        .nav-item:hover,
        .nav-item.active {
            background: rgba(99, 102, 241, 0.15);
            color: var(--white);
        }

        .nav-item.active {
            background: var(--gradient-1);
        }

        .nav-icon {
            font-size: 1.2rem;
        }

        .sidebar-footer {
            padding: 20px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
        }

        .user-avatar {
            width: 42px;
            height: 42px;
            background: var(--gradient-2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.95rem;
        }

        .user-role {
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
        }

        /* Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .header-actions {
            display: flex;
            gap: 15px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            border-radius: 20px 20px 0 0;
        }

        .stat-card:nth-child(1)::before {
            background: var(--gradient-1);
        }

        .stat-card:nth-child(2)::before {
            background: var(--gradient-4);
        }

        .stat-card:nth-child(3)::before {
            background: var(--gradient-2);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .stat-card:nth-child(1) .stat-icon {
            background: rgba(99, 102, 241, 0.15);
        }

        .stat-card:nth-child(2) .stat-icon {
            background: rgba(16, 185, 129, 0.15);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: rgba(236, 72, 153, 0.15);
        }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray-light);
            font-size: 0.9rem;
        }

        /* Alert Messages */
        .alert {
            padding: 16px 22px;
            border-radius: 14px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #f87171;
        }

        /* Buttons */
        .btn {
            padding: 12px 24px;
            font-size: 0.95rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--gradient-1);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.3);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.08);
            color: var(--light);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .btn-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
        }

        .btn-danger:hover {
            background: rgba(239, 68, 68, 0.25);
        }

        .btn-sm {
            padding: 8px 14px;
            font-size: 0.85rem;
        }

        .btn-icon {
            width: 38px;
            height: 38px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }

        /* Cards */
        .card {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .card-body {
            padding: 25px;
        }

        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--gray-light);
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 14px 18px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--white);
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
        }

        .form-control::placeholder {
            color: var(--gray);
        }

        /* Products Table */
        .products-list {
            margin-top: 30px;
        }

        .product-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 25px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 16px;
            margin-bottom: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .product-item:hover {
            background: rgba(255, 255, 255, 0.04);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .product-info {
            flex: 1;
        }

        .product-title {
            font-weight: 600;
            font-size: 1.05rem;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .product-url {
            color: var(--gray);
            font-size: 0.85rem;
            word-break: break-all;
        }

        .product-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
        }

        .status-inactive {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
        }

        .stock-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0 25px;
        }

        .stock-display {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 60px;
        }

        .stock-number {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stock-label {
            font-size: 0.7rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stock-btn {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .stock-btn-plus {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
        }

        .stock-btn-plus:hover {
            background: rgba(16, 185, 129, 0.25);
            transform: scale(1.1);
        }

        .stock-btn-minus {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
        }

        .stock-btn-minus:hover {
            background: rgba(239, 68, 68, 0.25);
            transform: scale(1.1);
        }

        .product-actions {
            display: flex;
            gap: 8px;
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: var(--dark-light);
            border-radius: 24px;
            width: 90%;
            max-width: 500px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: modalIn 0.3s ease;
        }

        @keyframes modalIn {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(20px);
            }

            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-header {
            padding: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 1.2rem;
            font-weight: 700;
        }

        .modal-close {
            background: none;
            border: none;
            color: var(--gray);
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .modal-close:hover {
            color: var(--white);
        }

        .modal-body {
            padding: 25px;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            color: var(--gray);
        }

        .empty-state .icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Checkbox */
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: var(--primary);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .menu-toggle {
                display: flex;
            }
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 20px;
            }

            .product-item {
                flex-direction: column;
                gap: 20px;
            }

            .stock-controls {
                margin: 0;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <div class="logo-icon">✨</div>
            <span class="logo-text">Admin Panel</span>
        </div>

        <nav class="nav-menu">
            <a href="index.php" class="nav-item active">
                <span class="nav-icon">📦</span>
                Ürün Yönetimi
            </a>
            <a href="../" class="nav-item" target="_blank">
                <span class="nav-icon">🌐</span>
                Siteyi Görüntüle
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">👤</div>
                <div>
                    <div class="user-name">
                        <?= e($_SESSION['admin_username'] ?? 'Admin') ?>
                    </div>
                    <div class="user-role">Yönetici</div>
                </div>
            </div>
            <a href="logout.php" class="nav-item" style="margin-top: 10px;">
                <span class="nav-icon">🚪</span>
                Çıkış Yap
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">📦 Ürün Yönetimi</h1>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="openAddModal()">
                    ➕ Yeni Ürün Ekle
                </button>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type'] ?>">
                <?= $message['type'] === 'success' ? '✅' : '❌' ?>
                <?= e($message['text']) ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-value">
                    <?= $totalProducts ?>
                </div>
                <div class="stat-label">Toplam Ürün</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-value">
                    <?= $activeProducts ?>
                </div>
                <div class="stat-label">Aktif Ürün</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-value">
                    <?= $totalStock ?>
                </div>
                <div class="stat-label">Toplam Stok</div>
            </div>
        </div>

        <!-- Products List -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Ürün Listesi</h2>
            </div>
            <div class="card-body">
                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <div class="icon">📭</div>
                        <h3>Henüz ürün eklenmemiş</h3>
                        <p>Yeni bir ürün eklemek için yukarıdaki butonu kullanın.</p>
                    </div>
                <?php else: ?>
                    <div class="products-list">
                        <?php foreach ($products as $product): ?>
                            <div class="product-item">
                                <div class="product-info">
                                    <div class="product-title">
                                        🎁
                                        <?= e($product['title']) ?>
                                        <span
                                            class="product-status <?= $product['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                            <?= $product['is_active'] ? '✓ Aktif' : '✗ Pasif' ?>
                                        </span>
                                    </div>
                                    <div class="product-url">🔗
                                        <?= e($product['url']) ?>
                                    </div>
                                </div>

                                <div class="stock-controls">
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit" name="decrease_stock" class="stock-btn stock-btn-minus">−</button>
                                    </form>

                                    <div class="stock-display">
                                        <span class="stock-number">
                                            <?= (int) $product['stock'] ?>
                                        </span>
                                        <span class="stock-label">Stok</span>
                                    </div>

                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit" name="increase_stock" class="stock-btn stock-btn-plus">+</button>
                                    </form>
                                </div>

                                <div class="product-actions">
                                    <button class="btn btn-secondary btn-sm"
                                        onclick='openEditModal(<?= json_encode($product) ?>)'>
                                        ✏️ Düzenle
                                    </button>
                                    <form method="POST" style="margin:0;"
                                        onsubmit="return confirm('Bu ürünü silmek istediğinize emin misiniz?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit" name="delete_product" class="btn btn-danger btn-sm">
                                            🗑️ Sil
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Add Product Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">➕ Yeni Ürün Ekle</h3>
                <button class="modal-close" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Ürün Başlığı</label>
                        <input type="text" name="title" class="form-control" placeholder="Örn: Nike Air Max" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Link (URL)</label>
                        <input type="url" name="url" class="form-control" placeholder="https://..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Başlangıç Stoğu</label>
                        <input type="number" name="stock" class="form-control" value="5" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeAddModal()">İptal</button>
                    <button type="submit" name="add_product" class="btn btn-primary">Ürün Ekle</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">✏️ Ürün Düzenle</h3>
                <button class="modal-close" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="product_id" id="edit_product_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Ürün Başlığı</label>
                        <input type="text" name="title" id="edit_title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Link (URL)</label>
                        <input type="url" name="url" id="edit_url" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stock" id="edit_stock" class="form-control" min="0" required>
                    </div>
                    <div class="form-group">
                        <div class="checkbox-wrapper">
                            <input type="checkbox" name="is_active" id="edit_is_active">
                            <label for="edit_is_active">Aktif (Sitede görünsün)</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">İptal</button>
                    <button type="submit" name="edit_product" class="btn btn-primary">Kaydet</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function openEditModal(product) {
            document.getElementById('edit_product_id').value = product.id;
            document.getElementById('edit_title').value = product.title;
            document.getElementById('edit_url').value = product.url;
            document.getElementById('edit_stock').value = product.stock;
            document.getElementById('edit_is_active').checked = product.is_active == 1;
            document.getElementById('editModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        // Close modal on outside click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function (e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });

        // Close modal on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
            }
        });
    </script>
</body>

</html>