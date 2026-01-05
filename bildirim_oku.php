<?php
session_start();

// Güvenlik kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit;
}

// Veritabanı Bağlantısı
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
} catch (PDOException $e) {
    die("Hata: " . $e->getMessage());
}

if (isset($_GET['id'])) {
    $bildirim_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // Sadece bu kullanıcıya ait olan bildirimi okundu yap (Güvenlik için user_id ekledik)
    $sorgu = $pdo->prepare("UPDATE bildirimler SET durum = 1 WHERE id = ? AND user_id = ?");
    $sorgu->execute([$bildirim_id, $user_id]);
}

// İşlem bitince geldiği sayfaya (Dashboard'a) geri gönder
header("Location: " . $_SERVER['HTTP_REFERER']);
exit;