<?php
require 'db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad_soyad = $_POST['ad_soyad'];
    $email = $_POST['email'];
    $sifre = $_POST['sifre'];

    // Aynı email var mı?
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $message = "Bu e-posta zaten kayıtlı. Lütfen giriş yapın.";
    } else {
        // Yeni kullanıcı kaydet
        $stmt = $pdo->prepare("INSERT INTO users (ad_soyad, email, sifre, rol) VALUES (?, ?, ?, 'ogrenci')");
        $stmt->execute([$ad_soyad, $email, $sifre]);
        $message = "Kayıt başarılı! Şimdi giriş yapabilirsiniz.";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kayıt Ol</title>
</head>
<body>
    <h2>Kayıt Ol</h2>
    <form method="POST">
        <input type="text" name="ad_soyad" placeholder="Ad Soyad" required><br><br>
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="sifre" placeholder="Şifre" required><br><br>
        <button type="submit">Kayıt Ol</button>
    </form>

    <p><?php echo $message; ?></p>
    <a href="login.php">Zaten hesabın var mı? Giriş yap</a>
</body>
</html>
