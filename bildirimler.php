<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
$pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
$user_id = $_SESSION['user_id'];
$sorgu = $pdo->prepare("SELECT * FROM bildirimler WHERE user_id = ? ORDER BY created_at DESC");
$sorgu->execute([$user_id]);
$tum_bildirimler = $sorgu->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Bildirim Geçmişi</title>
    <link rel="stylesheet" href="ogrenci_style.css">
</head>
<body>
    <div class="navbar">
        <div class="navbar-left"> <button id="menuToggle" class="menu-toggle-btn">☰</button> <img src="bilgi.png" alt="Logo" class="logo-image"> </div>
        <form method="POST" action="logout.php"><button class="logout-btn" type="submit">Çıkış Yap</button></form>
    </div>
    <div class="page-container">
        <div class="sidebar" id="sidebar">
            <ul>
                <li><a href="dashboard.php"><span class="menu-icon">📚</span> <span class="menu-text">Dersler</span></a></li>
                <li><a href="sinav_tarihleri.php"><span class="menu-icon">📅</span> <span class="menu-text">Sınav Tarihleri</span></a></li>
                <li><a href="sinav_sonuclari.php"><span class="menu-icon">📊</span> <span class="menu-text">Sınav Sonuçları</span></a></li>
                <li><a href="haftalik_program.php"><span class="menu-icon">⏰</span> <span class="menu-text">Haftalık Program</span></a></li>
                <li><a href="ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Hesap Ayarları</span></a></li>
            </ul>
        </div>
        <div class="main-content-wrapper">
            <h2 style="color: #6a1b9a;">📂 Tüm Bildirimlerim</h2>
            <div class="settings-grid">
                <?php foreach($tum_bildirimler as $b): ?>
                    <div class="card" style="<?= $b['durum'] == 0 ? 'border-top: 5px solid #2196F3; background: #f0f7ff;' : 'border-top: 5px solid #ccc;' ?>">
                        <strong><?= htmlspecialchars($b['baslik']) ?></strong>
                        <p><?= htmlspecialchars($b['mesaj']) ?></p>
                        <small><?= date('d.m.Y - H:i', strtotime($b['created_at'])) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <script>document.getElementById('menuToggle').onclick = function() { document.getElementById('sidebar').classList.toggle('collapsed'); };</script>
</body>
</html>