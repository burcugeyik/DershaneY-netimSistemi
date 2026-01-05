<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ogretmen') { header('Location: auth.php'); exit; }

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// VERİTABANI BAĞLANTISI
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

// İSTATİSTİKLERİ ÇEKME
$stmt_ders = $pdo->prepare("SELECT id, ders_adi FROM dersler WHERE ogretmen_id = ?");
$stmt_ders->execute([$user_id]);
$ogretilen_dersler = $stmt_ders->fetchAll(PDO::FETCH_ASSOC);
$ders_sayisi = count($ogretilen_dersler);

// Öğretmenin derslerine kayıtlı toplam öğrenci sayısını bulalım
$toplam_ogrenci_sayisi = 0;
if ($ders_sayisi > 0) {
    $ders_idleri = array_column($ogretilen_dersler, 'id');
    $in  = str_repeat('?,', count($ders_idleri) - 1) . '?';
    $stmt_o = $pdo->prepare("SELECT COUNT(DISTINCT ogrenci_id) FROM ogrenci_ders WHERE ders_id IN ($in)");
    $stmt_o->execute($ders_idleri);
    $toplam_ogrenci_sayisi = $stmt_o->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Öğretmen Paneli</title>
    <link rel="stylesheet" href="ogretmen_style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>

<div class="navbar">
    <div class="navbar-left">
        <button id="menuToggle" class="menu-toggle-btn">☰</button>
        <img src="bilgi.png" alt="Logo" class="logo-image" style="height:45px;">
    </div>
    <div style="font-weight: bold; color: #333;">Merhaba, <?= htmlspecialchars($user_name) ?></div>
    <form method="POST" action="logout.php">
        <button class="logout-btn" type="submit">Çıkış Yap</button>
    </form>
</div>

<div class="page-container">
    
    <div class="sidebar" id="sidebar">
        <ul>
            <li class="active"><a href="ogretmen_dashboard.php"><span class="menu-icon">🏠</span> <span class="menu-text">Ana Sayfa</span></a></li>
            <li><a href="ogretmen_dersler.php"><span class="menu-icon">📚</span> <span class="menu-text">Derslerim</span></a></li>
            <li><a href="not_giris.php"><span class="menu-icon">📝</span> <span class="menu-text">Not Girişi</span></a></li>
            <li><a href="ogrenci_listesi.php"><span class="menu-icon">🧑‍🎓</span> <span class="menu-text">Öğrenci Listesi</span></a></li>
            <li><a href="ogretmen_ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Ayarlar</span></a></li>
        </ul>
    </div>
<div class="main-content">
    
    <div class="card" style="margin-bottom: 20px; border-left: 5px solid #e91e63;">
        <h3 style="margin: 0; color: #333;">👋 Hoş Geldiniz, Sayın <?= htmlspecialchars($user_name) ?></h3>
        <p style="margin: 10px 0 0 0; color: #666; font-size: 0.9rem;">Bugün yapacaklarınız için hızlı bir özet aşağıdadır.</p>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        
        <div class="card" style="margin-bottom: 0;">
            <h3 style="font-size: 1.1rem; color: #d81b60; margin-top: 0;">📊 Genel Durum</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
                <tr style="border-bottom: 1px solid #fce4ec;">
                    <td style="padding: 10px 0; color: #555;">Aktif Dersleriniz:</td>
                    <td style="padding: 10px 0; text-align: right; font-weight: bold;"><?= $ders_sayisi ?></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: #555;">Toplam Öğrenci:</td>
                    <td style="padding: 10px 0; text-align: right; font-weight: bold;"><?= $toplam_ogrenci_sayisi ?></td>
                </tr>
            </table>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <h3 style="font-size: 1.1rem; color: #d81b60; margin-top: 0;">📢 Son Bildirimler</h3>
            <div style="max-height: 120px; overflow-y: auto;">
                <div style="padding: 8px; background: #fdf2f8; border-radius: 6px; margin-bottom: 8px; border-left: 3px solid #e91e63;">
                    <strong style="font-size: 0.85rem; color: #c2185b;">Sınav Tarihleri:</strong>
                    <span style="font-size: 0.8rem; color: #555; display: block;">Vize notları için son tarih 15 Ocak.</span>
                </div>
                <div style="padding: 8px; background: #fdf2f8; border-radius: 6px; border-left: 3px solid #e91e63;">
                    <strong style="font-size: 0.85rem; color: #c2185b;">Sistem:</strong>
                    <span style="font-size: 0.8rem; color: #555; display: block;">Öğrenci listesi filtreleme aktif.</span>
                </div>
            </div>
        </div>

    </div>

    <div class="card" style="margin-top: 20px;">
        <h3 style="font-size: 1.1rem; color: #d81b60; margin-top: 0;">⚡ Hızlı İşlemler</h3>
        <div style="display: flex; gap: 10px;">
            <button onclick="location.href='not_giris.php'" class="logout-btn" style="flex: 1; padding: 10px; font-size: 0.85rem; background: #6a1b9a;">Not Girişi Yap</button>
            <button onclick="location.href='ogrenci_listesi.php'" class="logout-btn" style="flex: 1; padding: 10px; font-size: 0.85rem; background: #00bcd4;">Listeyi Görüntüle</button>
        </div>
    </div>

</div>
</div>

<script>
    document.getElementById('menuToggle').onclick = function() {
        document.getElementById('sidebar').classList.toggle('collapsed');
    };
</script>

</body>
</html>