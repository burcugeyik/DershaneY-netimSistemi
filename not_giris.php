<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ogretmen') { header('Location: auth.php'); exit; }
$user_id = $_SESSION['user_id'];
$pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");

// Dersleri çek
$ders_sorgu = $pdo->prepare("SELECT id, ders_adi FROM dersler WHERE ogretmen_id = ?");
$ders_sorgu->execute([$user_id]);
$dersler = $ders_sorgu->fetchAll(PDO::FETCH_ASSOC);

// Seçili dersin TÜM öğrencilerini çek
$secili_ders = $_GET['ders_id'] ?? null;
$ogrenciler = [];
if ($secili_ders) {
    $ogrenci_sorgu = $pdo->prepare("SELECT u.id, u.ad_soyad FROM users u JOIN ogrenci_ders od ON u.id = od.ogrenci_id WHERE od.ders_id = ?");
    $ogrenci_sorgu->execute([$secili_ders]);
    $ogrenciler = $ogrenci_sorgu->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Not Girişi</title>
    <link rel="stylesheet" href="ogretmen_style.css">
</head>
<body>
    <div class="navbar">
        <button id="menuToggle" class="menu-toggle-btn">☰</button>
        
        <a href="logout.php" class="logout-btn">Çıkış</a>
    </div>
    <div class="page-container">
        <div class="sidebar" id="sidebar">
            <ul>
                <li><a href="ogretmen_dashboard.php"><span class="menu-icon">🏠</span><span class="menu-text">Ana Sayfa</span></a></li>
                <li><a href="ogretmen_dersler.php"><span class="menu-icon">📚</span> <span class="menu-text">Derslerim</span></a></li>
                <li><a href="not_giris.php"><span class="menu-icon">📝</span> <span class="menu-text">Not Girişi</span></a></li>
                <li><a href="ogrenci_listesi.php"><span class="menu-icon">🧑‍🎓</span> <span class="menu-text">Öğrenci Listesi</span></a></li>
                <li><a href="ogretmen_ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Ayarlar</span></a></li>
            
            </ul>
        </div>
        <div class="main-content">
            <div class="card">
                <h3>📝 Not Girişi</h3>
                <form method="GET">
                    <select name="ders_id" onchange="this.form.submit()">
                        <option value="">-- Ders Seç --</option>
                        <?php foreach($dersler as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= $secili_ders == $d['id'] ? 'selected' : '' ?>><?= $d['ders_adi'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <?php if($secili_ders && $ogrenciler): ?>
                <form action="not_kaydet.php" method="POST">
                    <input type="hidden" name="ders_id" value="<?= $secili_ders ?>">
                    <select name="sinav_adi" required>
                        <option value="1. Vize">1. Sınav</option>
                        <option value="Final">2. Sınav</option>
                    </select>
                    <table class="data-table">
                        <?php foreach($ogrenciler as $o): ?>
                        <tr>
                            <td><?= $o['ad_soyad'] ?></td>
                            <td><input type="number" name="notlar[<?= $o['id'] ?>]" min="0" max="100" required></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    <button type="submit" class="save-btn">Kaydet</button>
                </form>
                <?php endif; ?>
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