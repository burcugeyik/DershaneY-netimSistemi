<?php
// Hataları ekranda görmek için (Hata çözülünce bu 2 satırı silebilirsin)
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { 
    die("Bağlantı hatası: " . $e->getMessage()); 
}

$mesaj = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    // Kullanıcının sistemde olup olmadığını kontrol et
    $kontrol = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $kontrol->execute([$email]);
    
    if ($kontrol->rowCount() > 0) {
        // Talebi veritabanına işle (sifre_talebi sütununu 1 yap)
        $stmt = $pdo->prepare("UPDATE users SET sifre_talebi = 1 WHERE email = ?");
        if ($stmt->execute([$email])) {
            $mesaj = "<div style='color:green;'>✅ Talebiniz yöneticiye iletildi. Lütfen yöneticinizden yeni şifrenizi isteyin.</div>";
        }
    } else {
        $mesaj = "<div style='color:red;'>❌ Bu e-posta adresi sistemde kayıtlı değil.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Şifremi Unuttum</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f7f6; }
        .box { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); width: 350px; text-align: center; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
        button { background: #6a1b9a; color: white; border: none; padding: 10px; width: 100%; border-radius: 5px; cursor: pointer; }
        .back-link { display: block; margin-top: 15px; color: #666; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Şifre Sıfırlama</h2>
        <p style="font-size: 14px; color: #666;">E-posta adresinizi girerek yöneticiye şifre sıfırlama talebi gönderin.</p>
        
        <?= $mesaj ?>

        <form method="POST">
            <input type="email" name="email" placeholder="E-posta Adresiniz" required>
            <button type="submit">Yöneticiye Bildir</button>
        </form>
        
        <a href="auth.php" class="back-link">← Giriş Sayfasına Dön</a>
    </div>
</body>
</html>