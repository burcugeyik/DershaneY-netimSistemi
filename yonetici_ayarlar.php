<?php
session_start();

// GÜVENLİK KONTROLÜ
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'yonetici') {
    header('Location: auth.php');
    exit;
}

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Bağlantı hatası: " . $e->getMessage());
}

$mesaj = "";

// 1. PROFİL GÜNCELLEME (ŞİFRE DEĞİŞTİRME)
if (isset($_POST['profil_guncelle'])) {
    $yeni_ad = $_POST['ad_soyad'];
    $yeni_sifre = $_POST['sifre'];
    
    if (!empty($yeni_sifre)) {
        // Şifre girildiyse şifreyi de güncelle
        $stmt = $pdo->prepare("UPDATE users SET ad_soyad = ?, sifre = ? WHERE id = ?");
        $stmt->execute([$yeni_ad, $yeni_sifre, $_SESSION['user_id']]);
    } else {
        // Şifre boşsa sadece adı güncelle
        $stmt = $pdo->prepare("UPDATE users SET ad_soyad = WHERE id = ?");
        $stmt->execute([$yeni_ad, $_SESSION['user_id']]);
    }
    $mesaj = "✅ Profil bilgileriniz güncellendi.";
}

// 2. MEVCUT BİLGİLERİ ÇEKME
$sorgu = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$sorgu->execute([$_SESSION['user_id']]);
$user = $sorgu->fetch(PDO::FETCH_ASSOC);



// KURUM BİLGİLERİNİ GÜNCELLEME
if (isset($_POST['kurum_guncelle'])) {
    $k_adi = $_POST['kurum_adi'];
    $k_tel = $_POST['telefon'];
    $k_adres = $_POST['adres'];
    
    $stmt = $pdo->prepare("UPDATE kurum_bilgileri SET kurum_adi = ?, telefon = ?, adres = ? WHERE id = 1");
    $stmt->execute([$k_adi, $k_tel, $k_adres]);
    $mesaj = "✅ Kurum bilgileri başarıyla güncellendi.";
}

// KURUM BİLGİLERİNİ ÇEKME
$kurum = $pdo->query("SELECT * FROM kurum_bilgileri WHERE id = 1")->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetici Paneli - Sistem Ayarları</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #f17777, #ffe6c6); margin: 0; }
        .navbar { background: #2a2a2a; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1000; position: relative;}
        .logo-image { height: 45px; }
        .logout-btn { background: #ff4d4d; color: white; border: none; border-radius: 8px; padding: 8px 16px; cursor: pointer; font-weight: 500; }
        .page-container { display: flex; min-height: calc(100vh - 75px); }
        .sidebar { width: 250px; background: #3a3a3a; padding: 20px 0; flex-shrink: 0; }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li a { display: flex; align-items: center; padding: 15px 20px; text-decoration: none; color: #ffffff; border-left: 5px solid transparent; transition: 0.3s; }
        .sidebar ul li.active-yonetici a { background-color: #4a4a4a; border-left-color: #f39c12; font-weight: bold; }
        
        .main-content { flex-grow: 1; padding: 40px; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); max-width: 600px; margin: auto; }
        h2 { color: #2c3e50; border-left: 5px solid #f17777; padding-left: 10px; margin-top: 0; }
        label { display: block; margin-top: 15px; font-weight: 600; color: #555; }
        input, button { width: 100%; padding: 12px; margin-top: 8px; border-radius: 8px; border: 1px solid #ddd; box-sizing: border-box; }
        button { background: #2a2a2a; color: white; border: none; cursor: pointer; font-weight: bold; margin-top: 25px; transition: 0.3s; }
        button:hover { background: #f17777; }
        .alert { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>

<div class="navbar">
    <div class="navbar-left"><img src="bilgi.png" alt="Logo" class="logo-image"></div>
    <form method="POST" action="logout.php"><button class="logout-btn" type="submit">Çıkış Yap</button></form>
</div>

<div class="page-container">
    <div class="sidebar">
        <ul>
            <li><a href="yonetici_dashboard.php">🏠 Yönetim Paneli</a></li>
            <li><a href="yonetici_kullanici_ekle.php">👤 Kullanıcı Ekle</a></li>
            <li><a href="yonetici_sinav_ekle.php">📅 Sınav Ekle</a></li>
            <li><a href="yonetici_atama.php">🔗 Atama Yönetimi</a></li>
            <li><a href="yonetici_program.php">⏱ Program Atama</a></li>
            <li><a href="yonetici_odeme.php">💰 Ödeme Takibi</a></li>
            <li class="active-yonetici"><a href="yonetici_ayarlar.php">⚙️ Sistem Ayarları</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="card">
            <h2>⚙️ Profil Ayarları</h2>
            <?php if($mesaj): ?> <div class="alert"><?= $mesaj ?></div> <?php endif; ?>

            <form method="POST">
                <label>Ad Soyad:</label>
                <input type="text" name="ad_soyad" value="<?= htmlspecialchars($user['ad_soyad']) ?>" required>

                <label>E-posta (Değiştirilemez):</label>
                <input type="text" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background: #f9f9f9;">

                <label>Yeni Şifre (Boş bırakırsanız değişmez):</label>
                <input type="password" name="sifre" placeholder="********">

                <button type="submit" name="profil_guncelle">Bilgileri Güncelle</button>
            </form>
        </div>


                <div class="card" style="margin-top: 20px;">
    <h2>🏢 Kurum Bilgileri</h2>
    <form method="POST">
        <label>Kurum Adı:</label>
        <input type="text" name="kurum_adi" value="<?= htmlspecialchars($kurum['kurum_adi'] ?? '') ?>">

        <label>Telefon:</label>
        <input type="text" name="telefon" value="<?= htmlspecialchars($kurum['telefon'] ?? '') ?>">

        <label>Adres:</label>
        <textarea name="adres" style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd; margin-top:8px;"><?= htmlspecialchars($kurum['adres'] ?? '') ?></textarea>

        <button type="submit" name="kurum_guncelle" style="background:#f39c12;">Kurum Bilgilerini Kaydet</button>
    </form>
</div>



    </div>
</div>

</body>
</html>