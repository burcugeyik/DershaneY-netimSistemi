<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
} catch (PDOException $e) { die("Bağlantı hatası"); }

$user_id = $_SESSION['user_id'];
$sorgu = $pdo->prepare("SELECT p.*, d.ders_adi FROM program p JOIN dersler d ON p.ders_id = d.id JOIN ogrenci_ders od ON d.id = od.ders_id WHERE od.ogrenci_id = ? ORDER BY FIELD(p.gun, 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'), p.baslangic_saati");
$sorgu->execute([$user_id]);
$haftalik_program = $sorgu->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Haftalık Program</title>
    <link rel="stylesheet" href="ogrenci_style.css">
    <style>
        .schedule-table { width: 100%; border-collapse: collapse; background: white; }
        .schedule-table th, .schedule-table td { border: 1px solid #eee; padding: 15px; text-align: center; }
        .schedule-table th { background: #f3e5f5; color: #6a1b9a; }
    </style>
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
                <li class="active"><a href="haftalik_program.php"><span class="menu-icon">⏰</span> <span class="menu-text">Haftalık Program</span></a></li>
                <li><a href="ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Hesap Ayarları</span></a></li>
            </ul>
        </div>
        <div class="main-content-wrapper">
            <div class="card">
                <h3>⏰ Haftalık Ders Programı</h3>
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Saat</th><th>Pazartesi</th><th>Salı</th><th>Çarşamba</th><th>Perşembe</th><th>Cuma</th><th>Cumartesi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($haftalik_program)): ?>
                            <?php foreach ($haftalik_program as $ders): ?>
                                <tr>
                                    <td style="font-weight: bold;"><?= date('H:i', strtotime($ders['baslangic_saati'])) ?> - <?= date('H:i', strtotime($ders['bitis_saati'])) ?></td>
                                    <td><?= ($ders['gun'] == 'Pazartesi') ? htmlspecialchars($ders['ders_adi']) : '-' ?></td>
                                    <td><?= ($ders['gun'] == 'Salı') ? htmlspecialchars($ders['ders_adi']) : '-' ?></td>
                                    <td><?= ($ders['gun'] == 'Çarşamba') ? htmlspecialchars($ders['ders_adi']) : '-' ?></td>
                                    <td><?= ($ders['gun'] == 'Perşembe') ? htmlspecialchars($ders['ders_adi']) : '-' ?></td>
                                    <td><?= ($ders['gun'] == 'Cuma') ? htmlspecialchars($ders['ders_adi']) : '-' ?></td>
                                    <td><?= ($ders['gun'] == 'Cumartesi') ? htmlspecialchars($ders['ders_adi']) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7">Program tanımlanmamış.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script>document.getElementById('menuToggle').onclick = function() { document.getElementById('sidebar').classList.toggle('collapsed'); };</script>
</body>
</html>