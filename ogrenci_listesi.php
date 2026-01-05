<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ogretmen') { header('Location: auth.php'); exit; }

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

$ogretmen_id = $_SESSION['user_id'];

// TEK VE NET SORGU: Öğretmenin sorumlu olduğu TÜM dersleri ve öğrencileri getirir
$query = "
    SELECT DISTINCT u.ad_soyad, u.email, d.ders_adi 
    FROM users u
    JOIN ogrenci_ders od ON u.id = od.ogrenci_id
    JOIN dersler d ON od.ders_id = d.id
    WHERE d.ogretmen_id = ?
    ORDER BY d.ders_adi ASC, u.ad_soyad ASC
";

$stmt = $pdo->prepare($query);
$stmt->execute([$ogretmen_id]);
$ogrenciler = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Öğrenci Listesi</title>
    <link rel="stylesheet" href="ogretmen_style.css">
    <style>
        /* Tabloyu daha profesyonel gösteren ek stil */
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .data-table th, .data-table td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        .data-table th { background-color: #f8f9fa; color: #6a1b9a; }
        .badge { background:#6a1b9a; color:white; padding:5px 10px; border-radius:5px; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-left">
            <button id="menuToggle" class="menu-toggle-btn">☰</button>
            <img src="bilgi.png" alt="Logo" style="height:45px;">
        </div>
        <a href="logout.php" class="logout-btn">Çıkış Yap</a>
    </div>

    <div class="page-container">
        <div class="sidebar" id="sidebar">
            <ul>
                <li><a href="ogretmen_dashboard.php"><span class="menu-icon">🏠</span><span class="menu-text">Ana Sayfa</span></a></li>
                <li><a href="ogretmen_dersler.php"><span class="menu-icon">📚</span><span class="menu-text">Derslerim</span></a></li>
                <li><a href="not_giris.php"><span class="menu-icon">📝</span><span class="menu-text">Not Girişi</span></a></li>
                <li class="active"><a href="ogrenci_listesi.php"><span class="menu-icon">🧑‍🎓</span><span class="menu-text">Öğrenci Listesi</span></a></li>
                <li><a href="ogretmen_ayarlar.php"><span class="menu-icon">⚙️</span><span class="menu-text">Ayarlar</span></a></li>
            </ul>
        </div>

        <div class="main-content-wrapper">
            <div style="padding: 40px; width: 100%; max-width: 1400px; margin: 0 auto;">
                <div class="card">
                    <h3>🧑‍🎓 Sorumlu Olduğum Öğrenciler</h3>
                    <p style="color: #888; font-size: 0.9rem;">Girdiğiniz tüm derslerdeki (Biyoloji, Kimya vb.) öğrenci listesi aşağıdadır.</p>
                    
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Öğrenci Ad Soyad</th>
                                <th>E-Posta (İletişim)</th>
                                <th>Ders Branşı</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($ogrenciler) > 0): ?>
                                <?php foreach ($ogrenciler as $o): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($o['ad_soyad']) ?></strong></td>
                                    <td><?= htmlspecialchars($o['email']) ?></td>
                                    <td><span class="badge"><?= htmlspecialchars($o['ders_adi']) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 20px; color: #999;">Henüz hiçbir derse öğrenci atanmamış.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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