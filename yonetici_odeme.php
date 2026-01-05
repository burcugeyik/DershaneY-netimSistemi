<?php
session_start();

// GÜVENLİK KONTROLÜ
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'yonetici') {
    header('Location: auth.php');
    exit;
}

// VERİTABANI BAĞLANTISI
$host = '127.0.0.1';
$db   = 'dershane';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Veritabanı bağlantı hatası: " . $e->getMessage());
}

// 1. ADIM: EKSİK ÖĞRENCİLERİ OTOMATİK EKLE (Eskiler de gelsin diye)
try {
    $sync_sql = "INSERT INTO odemeler (ogrenci_id, toplam_borc, miktar, aciklama)
                 SELECT id, 0, 0, 'Sistem Kaydı' 
                 FROM users 
                 WHERE rol = 'ogrenci' 
                 AND id NOT IN (SELECT ogrenci_id FROM odemeler)";
    $pdo->query($sync_sql);
} catch (PDOException $e) {
    // Hata olsa bile devam etsin
}

// 2. ADIM: ÖDEME GÜNCELLEME VEYA BORÇ TANIMLAMA İŞLEMİ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['odeme_yap'])) {
        $id = $_POST['odeme_id'];
        $miktar = $_POST['miktar'];
        $stmt = $pdo->prepare("UPDATE odemeler SET miktar = miktar + ? WHERE id = ?");
        $stmt->execute([$miktar, $id]);
        echo "<script>alert('Tahsilat başarıyla kaydedildi!'); window.location.href='yonetici_odeme.php';</script>";
        exit;
    }

    if (isset($_POST['borc_guncelle'])) {
        $id = $_POST['odeme_id'];
        $yeni_borc = $_POST['yeni_borc'];
        $stmt = $pdo->prepare("UPDATE odemeler SET toplam_borc = ? WHERE id = ?");
        $stmt->execute([$yeni_borc, $id]);
        echo "<script>alert('Toplam borç güncellendi!'); window.location.href='yonetici_odeme.php';</script>";
        exit;
    }
}

// 3. ADIM: VERİ ÇEKME (Hesaplamalı)
try {
    $odemeler = $pdo->query("SELECT o.id, o.toplam_borc, o.miktar as odenen, 
                             (o.toplam_borc - o.miktar) as kalan, u.ad_soyad 
                             FROM odemeler o 
                             JOIN users u ON o.ogrenci_id = u.id 
                             ORDER BY u.ad_soyad ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $odemeler = [];
    $error = "Hata: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetici Paneli - Ödeme Takibi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #f17777, #ffe6c6); margin: 0; }
        .navbar { background: #2a2a2aff; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.2); z-index: 1000; }
        .logo-image { height: 45px; }
        .logout-btn { background: #ff4d4d; color: white; border: none; border-radius: 8px; padding: 8px 16px; cursor: pointer; font-weight: 500; }
        .page-container { display: flex; min-height: calc(100vh - 75px); }
        .sidebar { width: 250px; background: #3a3a3a; padding: 20px 0; flex-shrink: 0; }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li a { display: flex; align-items: center; padding: 15px 20px; text-decoration: none; color: #ffffff; border-left: 5px solid transparent; transition: 0.3s; }
        .sidebar ul li.active-yonetici a { background-color: #4a4a4a; border-left-color: #ff4d4d; font-weight: bold; }
        .main-content { flex-grow: 1; padding: 40px; display: flex; justify-content: center; align-items: flex-start; }
        .card { background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); padding: 30px; width: 100%; max-width: 1200px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8f9fa; padding: 12px; text-align: left; color: #666; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; }
        .btn-pay { background: #2e7d32; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-update { background: #333; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 11px; }
        .inp { width: 80px; padding: 5px; border: 1px solid #ddd; border-radius: 4px; }
    </style>
</head>
<body>

<div class="navbar">
    <div class="navbar-left"> 
        <img src="bilgi.png" alt="Logo" class="logo-image">
    </div>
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
            <li class="active-yonetici"><a href="yonetici_odeme.php">💰 Ödeme Takibi</a></li>                
            <li><a href="yonetici_ayarlar.php">⚙️ Sistem Ayarları</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="card">
            <h3 style="color: #ff4d4d; margin-top:0;">💰 Öğrenci Ödeme ve Borç Takibi</h3>
            
            <table>
                <thead>
                    <tr>
                        <th>Öğrenci Adı</th>
                        <th>Toplam Borç (Tanımla)</th>
                        <th>Ödenen</th>
                        <th>Kalan Borç</th>
                        <th>Tahsilat Yap</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($odemeler)): foreach($odemeler as $o): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($o['ad_soyad']) ?></strong></td>
                        
                        <td>
                            <form method="POST" style="display:flex; gap:5px;">
                                <input type="hidden" name="odeme_id" value="<?= $o['id'] ?>">
                                <input type="number" name="yeni_borc" class="inp" value="<?= $o['toplam_borc'] ?>" step="0.01">
                                <button type="submit" name="borc_guncelle" class="btn-update">Güncelle</button>
                            </form>
                        </td>

                        <td style="color: green; font-weight: bold;"><?= number_format($o['odenen'], 2) ?> TL</td>
                        
                        <td style="color: #c0392b; font-weight: bold;">
                            <?= number_format($o['kalan'], 2) ?> TL
                        </td>

                        <td>
                            <form method="POST" style="display:flex; gap:5px;">
                                <input type="hidden" name="odeme_id" value="<?= $o['id'] ?>">
                                <input type="number" name="miktar" class="inp" placeholder="0.00" step="0.01" required>
                                <button type="submit" name="odeme_yap" class="btn-pay">Tahsil</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="5" style="text-align:center;">Henüz öğrenci kaydı bulunamadı.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>