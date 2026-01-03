<?php
/**
 * Ana Sayfa - Ziyaretçi Arayüzü
 * Influencer Link Yönetim Sistemi
 */

require_once 'config.php';

$db = getDB();

// Aktif ürünleri getir
$stmt = $db->query("SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC");
$products = $stmt->fetchAll();

// "Aldım" butonu işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_product'])) {
    $productId = (int) $_POST['product_id'];
    $token = $_POST['csrf_token'] ?? '';

    if (validateCSRFToken($token)) {
        // Stok kontrolü ve güncelleme
        $stmt = $db->prepare("UPDATE products SET stock = stock - 1, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND stock > 0");
        $stmt->execute([$productId]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Tebrikler! Ürün başarıyla alındı.'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Bu ürün tükendi!'];
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$csrfToken = generateCSRFToken();
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Özel Linklerim | Influencer</title>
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
            --gray: #64748b;
            --gray-light: #94a3b8;
            --light: #f8fafc;
            --white: #ffffff;
            --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --gradient-2: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --gradient-3: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            --shadow-sm: 0 4px 15px rgba(0, 0, 0, 0.1);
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
            overflow-x: hidden;
        }

        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bg-animation::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at 20% 80%, rgba(99, 102, 241, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(236, 72, 153, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(245, 158, 11, 0.1) 0%, transparent 40%);
            animation: bgMove 20s ease-in-out infinite;
        }

        @keyframes bgMove {

            0%,
            100% {
                transform: translate(0, 0) rotate(0deg);
            }

            25% {
                transform: translate(-5%, 5%) rotate(5deg);
            }

            50% {
                transform: translate(5%, -5%) rotate(-5deg);
            }

            75% {
                transform: translate(-3%, -3%) rotate(3deg);
            }
        }

        /* Floating Orbs */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.4;
            animation: float 15s ease-in-out infinite;
        }

        .orb-1 {
            width: 400px;
            height: 400px;
            background: var(--primary);
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }

        .orb-2 {
            width: 300px;
            height: 300px;
            background: var(--secondary);
            bottom: -50px;
            left: -50px;
            animation-delay: -5s;
        }

        .orb-3 {
            width: 200px;
            height: 200px;
            background: var(--accent);
            top: 50%;
            left: 50%;
            animation-delay: -10s;
        }

        @keyframes float {

            0%,
            100% {
                transform: translate(0, 0) scale(1);
            }

            25% {
                transform: translate(30px, -30px) scale(1.05);
            }

            50% {
                transform: translate(-20px, 20px) scale(0.95);
            }

            75% {
                transform: translate(20px, 10px) scale(1.02);
            }
        }

        /* Container */
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
            position: relative;
            z-index: 1;
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 50px;
            padding: 40px;
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .header h1 {
            font-size: 2.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-light), var(--secondary), var(--accent));
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: gradientMove 5s ease infinite;
            margin-bottom: 15px;
        }

        @keyframes gradientMove {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        .header p {
            font-size: 1.1rem;
            color: var(--gray-light);
            font-weight: 400;
        }

        .header .icon {
            font-size: 4rem;
            margin-bottom: 20px;
            display: inline-block;
            animation: bounce 2s ease infinite;
        }

        @keyframes bounce {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        /* Message Alert */
        .alert {
            padding: 18px 25px;
            border-radius: 16px;
            margin-bottom: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.5s ease;
            backdrop-filter: blur(10px);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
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

        /* Products Grid */
        .products {
            display: grid;
            gap: 20px;
        }

        .product-card {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 28px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-1);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
            border-color: rgba(99, 102, 241, 0.3);
            box-shadow: 0 20px 60px rgba(99, 102, 241, 0.15);
        }

        .product-card:hover::before {
            opacity: 1;
        }

        .product-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }

        .product-info {
            flex: 1;
            min-width: 200px;
        }

        .product-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--white);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .product-title .emoji {
            font-size: 1.5rem;
        }

        .product-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-light);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            padding: 8px 16px;
            background: rgba(99, 102, 241, 0.1);
            border-radius: 10px;
            transition: all 0.3s ease;
            word-break: break-all;
        }

        .product-link:hover {
            background: rgba(99, 102, 241, 0.2);
            color: var(--white);
        }

        .product-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .stock-badge {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            min-width: 80px;
        }

        .stock-number {
            font-size: 2rem;
            font-weight: 800;
            background: var(--gradient-3);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stock-label {
            font-size: 0.75rem;
            color: var(--gray-light);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 3px;
        }

        .btn-claim {
            padding: 15px 30px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-claim.available {
            background: var(--gradient-1);
            color: white;
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.35);
        }

        .btn-claim.available:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 35px rgba(99, 102, 241, 0.45);
        }

        .btn-claim.sold-out {
            background: rgba(255, 255, 255, 0.05);
            color: var(--gray);
            cursor: not-allowed;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .empty-state .icon {
            font-size: 5rem;
            margin-bottom: 25px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            color: var(--gray-light);
            font-weight: 500;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 40px 20px;
            margin-top: 50px;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .footer a {
            color: var(--primary-light);
            text-decoration: none;
            font-weight: 500;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        /* Admin Link */
        .admin-link {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 12px 20px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            color: var(--gray);
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .admin-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }

            .product-content {
                flex-direction: column;
                align-items: stretch;
            }

            .product-actions {
                justify-content: space-between;
                width: 100%;
            }

            .container {
                padding: 20px 15px;
            }
        }
    </style>
</head>

<body>
    <div class="bg-animation"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <div class="container">
        <header class="header">
            <div class="icon">✨</div>
            <h1>Özel Linklerim</h1>
            <p>Sizin için seçtiğim özel fırsatlar! Acele edin, stoklar sınırlı. 🔥</p>
        </header>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type'] === 'success' ? 'success' : 'error' ?>">
                <?= $message['type'] === 'success' ? '✅' : '❌' ?>
                <?= e($message['text']) ?>
            </div>
        <?php endif; ?>

        <div class="products">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <div class="icon">📦</div>
                    <h3>Henüz ürün eklenmemiş</h3>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-content">
                            <div class="product-info">
                                <h3 class="product-title">
                                    <span class="emoji">🎁</span>
                                    <?= e($product['title']) ?>
                                </h3>
                                <a href="<?= e($product['url']) ?>" target="_blank" rel="noopener" class="product-link">
                                    🔗 Linke Git
                                </a>
                            </div>
                            <div class="product-actions">
                                <div class="stock-badge">
                                    <span class="stock-number">
                                        <?= (int) $product['stock'] ?>
                                    </span>
                                    <span class="stock-label">Kalan</span>
                                </div>
                                <?php if ($product['stock'] > 0): ?>
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                        <button type="submit" name="claim_product" class="btn-claim available">
                                            ✋ Aldım
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn-claim sold-out" disabled>
                                        ❌ Tükendi
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <footer class="footer">
            <p>© 2026 Influencer Links | Tüm hakları saklıdır.</p>
        </footer>
    </div>

    <a href="admin/" class="admin-link">🔐 Admin</a>
</body>

</html>