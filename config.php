<?php
/**
 * Veritabanı Konfigürasyonu
 * SQLite veritabanı bağlantısı
 */

// Hata raporlama
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Veritabanı dosyası
define('DB_PATH', __DIR__ . '/database/links.db');

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Veritabanı bağlantısı al
 */
function getDB() {
    static $db = null;
    
    if ($db === null) {
        // Veritabanı klasörünü oluştur
        $dbDir = dirname(DB_PATH);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }
        
        try {
            $db = new PDO('sqlite:' . DB_PATH);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Tabloları oluştur
            initDatabase($db);
        } catch (PDOException $e) {
            die('Veritabanı bağlantı hatası: ' . $e->getMessage());
        }
    }
    
    return $db;
}

/**
 * Veritabanı tablolarını oluştur
 */
function initDatabase($db) {
    // Ürünler tablosu
    $db->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255) NOT NULL,
            url TEXT NOT NULL,
            stock INTEGER DEFAULT 5,
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Admin kullanıcıları tablosu
    $db->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Varsayılan admin kullanıcısı oluştur (admin/admin123)
    $stmt = $db->query("SELECT COUNT(*) as count FROM admins");
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $db->prepare("INSERT INTO admins (username, password) VALUES (?, ?)")
           ->execute(['admin', $hashedPassword]);
    }
}

/**
 * CSRF Token oluştur
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token doğrula
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Admin oturumu kontrol
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * XSS koruması için escape
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
