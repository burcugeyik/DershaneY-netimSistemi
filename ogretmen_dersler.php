<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ogretmen') { header('Location: auth.php'); exit; }

$user_id = $_SESSION['user_id'];

// PDO BAĞLANTISI
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

// ÖĞRETMENİN DERSLERİNİ ÇEK
$sql = "SELECT d.*, 
        (SELECT COUNT(*) FROM ogrenci_ders WHERE ders_id = d.id) as ogrenci_sayisi 
        FROM dersler d 
        WHERE d.ogretmen_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$dersler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Öğretmen Paneli - Derslerim</title>
    <link rel="stylesheet" href="ogretmen_style.css">
</head>
<body>
    <div class="navbar">
        <div class="navbar-left"> 
            <button id="menuToggle" class="menu-toggle-btn">☰</button>
            <div class="navbar-logo">
                <img src="bilgi.png" alt="Logo" style="height: 45px !important; width: auto !important; display: block !important;">
            </div>
        </div>
        <form method="POST" action="logout.php">
            <button class="logout-btn" type="submit">Çıkış Yap</button>
        </form>
    </div>

    <div class="page-container">
        <div class="sidebar" id="sidebar">
            <ul>
                <li><a href="ogretmen_dashboard.php"><span class="menu-icon">🏠</span> <span class="menu-text">Ana Sayfa</span></a></li>
                <li class="active"><a href="ogretmen_dersler.php"><span class="menu-icon">📚</span> <span class="menu-text">Derslerim</span></a></li>
                <li><a href="not_giris.php"><span class="menu-icon">📝</span> <span class="menu-text">Not Girişi</span></a></li>
                <li><a href="ogrenci_listesi.php"><span class="menu-icon">🧑‍🎓</span> <span class="menu-text">Öğrenci Listesi</span></a></li>
                <li><a href="ogretmen_ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Ayarlar</span></a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="card">
                <h3>📚 Sorumlu Olduğunuz Dersler</h3>
                <p>Aşağıda, sistemde üzerinize tanımlanmış derslerin listesi yer almaktadır.</p>

                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ders Adı</th>
                            <th>Toplam Öğrenci</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($dersler): foreach($dersler as $d): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($d['ders_adi']) ?></strong></td>
                            <td><?= $d['ogrenci_sayisi'] ?> Öğrenci</td>
                            <td>
                                <button onclick="location.href='ogrenci_listesi.php'" class="action-button add-btn">Listeyi Gör</button>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="3" style="text-align:center;">Henüz atanmış bir dersiniz bulunmuyor.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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