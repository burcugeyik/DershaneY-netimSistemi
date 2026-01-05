<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

$user_id = $_SESSION['user_id'];

$sorgu = $pdo->prepare("
    SELECT sn.*, d.ders_adi 
    FROM sinav_sonuclari sn 
    JOIN dersler d ON sn.ders_id = d.id 
    WHERE sn.ogrenci_id = ?
    ORDER BY sn.tarih DESC
");
$sorgu->execute([$user_id]);
$sonuclar = $sorgu->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sınav Sonuçlarım - Bilgi Köprüsü</title>
    <link rel="stylesheet" href="ogrenci_style.css">
    <style>
        .data-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .data-table th, .data-table td { padding: 15px; border-bottom: 1px solid #eee; text-align: left; }
        .data-table th { background: #f8f9fa; color: #6a1b9a; font-weight: bold; }
        .puan-yuksek { color: #2e7d32; font-weight: bold; background: #e8f5e9; padding: 4px 10px; border-radius: 5px; }
        .puan-dusuk { color: #c62828; font-weight: bold; background: #ffebee; padding: 4px 10px; border-radius: 5px; }
    </style>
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
                <li class="active"><a href="sinav_sonuclari.php"><span class="menu-icon">📊</span> <span class="menu-text">Sınav Sonuçları</span></a></li>
                <li><a href="haftalik_program.php"><span class="menu-icon">⏰</span> <span class="menu-text">Haftalık Program</span></a></li>
                <li><a href="ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Hesap Ayarları</span></a></li>
            </ul>
        </div>
        
        <div class="main-content-wrapper">
            <div class="card">
                <h3>📊 Sınav Sonuçlarım</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ders Adı</th>
                            <th>Sınav Adı</th>
                            <th>Puan</th>
                            <th>Tarih</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($sonuclar)): ?>
                            <tr><td colspan="4" style="text-align:center; color:#999; padding:20px;">Henüz açıklanmış bir sınav sonucunuz bulunmuyor.</td></tr>
                        <?php else: ?>
                            <?php foreach($sonuclar as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['ders_adi']) ?></td>
                                <td><?= htmlspecialchars($s['sinav_adi']) ?></td>
                                <td>
                                    <span class="<?= $s['puan'] >= 50 ? 'puan-yuksek' : 'puan-dusuk' ?>">
                                        <?= $s['puan'] ?>
                                    </span>
                                </td>
                                <td><?= date('d.m.Y', strtotime($s['tarih'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script>document.getElementById('menuToggle').onclick = function() { document.getElementById('sidebar').classList.toggle('collapsed'); };</script>
</body>
</html>