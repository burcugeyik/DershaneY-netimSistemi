<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

$user_id = $_SESSION['user_id'];
$tablo_adi = "users"; // Veritabanındaki tablo adın "users" ise burayı güncelle

try {
    $sorgu = $pdo->prepare("SELECT ad_soyad, email as eposta, rol as role FROM $tablo_adi WHERE id = ?");
    $sorgu->execute([$user_id]);
    $user = $sorgu->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) { $user = false; }

if (!$user) {
    $user = ['ad_soyad' => $_SESSION['user_name'] ?? 'Öğrenci', 'eposta' => $_SESSION['user_email'] ?? 'E-posta yok', 'role' => $_SESSION['role'] ?? 'ogrenci'];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Hesap Ayarları</title>
    <link rel="stylesheet" href="ogrenci_style.css">
</head>
<body>
    <div class="navbar">
        <div class="navbar-left"> 
            <button id="menuToggle" class="menu-toggle-btn">☰</button>
            <img src="bilgi.png" alt="Logo" class="logo-image">
        </div>
        <form method="POST" action="logout.php"><button class="logout-btn" type="submit">Çıkış Yap</button></form>
    </div>

    <div class="page-container">
        <div class="sidebar" id="sidebar">
            <ul>
                <li><a href="dashboard.php"><span class="menu-icon">📚</span> <span class="menu-text">Dersler</span></a></li>
                <li><a href="sinav_tarihleri.php"><span class="menu-icon">📅</span> <span class="menu-text">Sınav Tarihleri</span></a></li>
                <li><a href="sinav_sonuclari.php"><span class="menu-icon">📊</span> <span class="menu-text">Sınav Sonuçları</span></a></li>
                <li><a href="haftalik_program.php"><span class="menu-icon">⏰</span> <span class="menu-text">Haftalık Program</span></a></li>
                <li class="active"><a href="ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Hesap Ayarları</span></a></li>
            </ul>
        </div>

        <div class="main-content-wrapper">
            <div class="card" style="max-width: 800px;">
                <h3>⚙️ Hesap Bilgilerim</h3>
                <div style="display: flex; flex-direction: column; gap: 20px; margin-top: 20px;">
                    <div>
                        <label style="display: block; font-size: 12px; color: #888; font-weight: bold;">AD SOYAD</label>
                        <div style="background: #f9f9f9; padding: 12px; border-radius: 8px; border: 1px solid #eee;"><?= htmlspecialchars($user['ad_soyad']) ?></div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; color: #888; font-weight: bold;">E-POSTA ADRESİ</label>
                        <div style="background: #f9f9f9; padding: 12px; border-radius: 8px; border: 1px solid #eee;"><?= htmlspecialchars($user['eposta']) ?></div>
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; color: #888; font-weight: bold;">ÜYELİK TİPİ</label>
                        <div style="display: inline-block; background: #f3e5f5; color: #6a1b9a; padding: 5px 15px; border-radius: 20px; font-weight: bold;"><?= htmlspecialchars($user['role']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>document.getElementById('menuToggle').onclick = function() { document.getElementById('sidebar').classList.toggle('collapsed'); };</script>
</body>
</html>