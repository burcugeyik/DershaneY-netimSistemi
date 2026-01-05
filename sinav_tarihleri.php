<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

$user_id = $_SESSION['user_id'];

try {
    $sorgu = $pdo->prepare("SELECT s.*, d.ders_adi 
                            FROM sinavlar s
                            LEFT JOIN dersler d ON s.ders_id = d.id
                            ORDER BY s.tarih ASC");
    $sorgu->execute();
    $sinav_tarihleri = $sorgu->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $sinav_tarihleri = []; }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sınav Tarihleri - Bilgi Köprüsü</title>
    <link rel="stylesheet" href="ogrenci_style.css">
    <style>
        .data-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .data-table th, .data-table td { padding: 15px; border-bottom: 1px solid #eee; text-align: left; }
        .data-table th { background: #f8f9fa; color: #6a1b9a; font-weight: bold; }
        .badge-date { background: #e3f2fd; color: #1976d2; padding: 5px 10px; border-radius: 8px; font-weight: bold; font-size: 0.85rem; }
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
                <li class="active"><a href="sinav_tarihleri.php"><span class="menu-icon">📅</span> <span class="menu-text">Sınav Tarihleri</span></a></li>
                <li><a href="sinav_sonuclari.php"><span class="menu-icon">📊</span> <span class="menu-text">Sınav Sonuçları</span></a></li>
                <li><a href="haftalik_program.php"><span class="menu-icon">⏰</span> <span class="menu-text">Haftalık Program</span></a></li>
                <li><a href="ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Hesap Ayarları</span></a></li>
            </ul>
        </div>

        <div class="main-content-wrapper">
            <div class="card">
                <h3>📅 Yaklaşan Sınav Tarihleri</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ders</th>
                            <th>Konu</th>
                            <th>Tarih</th>
                            <th>Saat</th>
                            <th>Süre</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sinav_tarihleri)): ?>
                            <tr><td colspan="5" style="text-align:center; color:#999;">Yaklaşan bir sınav bulunmamaktadır.</td></tr>
                        <?php else: ?>
                            <?php foreach ($sinav_tarihleri as $sinav): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($sinav['ders_adi'] ?? 'Genel Sınav') ?></strong></td>
                                    <td><?= htmlspecialchars($sinav['konu']) ?></td>
                                    <td><span class="badge-date"><?= date('d.m.Y', strtotime($sinav['tarih'])) ?></span></td>
                                    <td><?= htmlspecialchars($sinav['saat']) ?></td>
                                    <td><?= htmlspecialchars($sinav['sure']) ?> Dakika</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card" style="border-left: 5px solid #fbc02d; background: #fffde7;">
                <p style="margin:0; font-size:0.9rem; color:#856404;">⚠️ <strong>Bilgi:</strong> Sınav saatinden en az 15 dakika önce sınav salonunda hazır bulunmanız gerekmektedir.</p>
            </div>
        </div>
    </div>
    <script>document.getElementById('menuToggle').onclick = function() { document.getElementById('sidebar').classList.toggle('collapsed'); };</script>
</body>
</html>