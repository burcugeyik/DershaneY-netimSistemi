<?php
session_start();

// GÜVENLİK KONTROLÜ
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'yonetici') {
    header('Location: auth.php');
    exit;
}

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Bağlantı hatası: " . $e->getMessage());
}

$mesaj = "";

// 1. SİLME İŞLEMİ
if (isset($_GET['sil_ogrenci_id']) && isset($_GET['sil_ders_id'])) {
    $stmt = $pdo->prepare("DELETE FROM ogrenci_ders WHERE ogrenci_id = ? AND ders_id = ?");
    $stmt->execute([$_GET['sil_ogrenci_id'], $_GET['sil_ders_id']]);
    header("Location: yonetici_atama.php?durum=silindi");
    exit;
}

// --- ÖĞRETMEN ATAMASINI KALDIRMA ---
if (isset($_GET['hoca_atama_sil_id'])) {
    $ders_id = $_GET['hoca_atama_sil_id'];
    $stmt = $pdo->prepare("UPDATE dersler SET ogretmen_id = NULL WHERE id = ?");
    if ($stmt->execute([$ders_id])) {
        header("Location: yonetici_atama.php?durum=hoca_silindi");
        exit;
    }
}

// 2. FORM İŞLEMLERİ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ders_olustur'])) {
        $ders_adi = $_POST['yeni_ders_adi'];
        $ogretmen_id = $_POST['ogretmen_id'];
        if (!empty($ders_adi) && !empty($ogretmen_id)) {
            $stmt = $pdo->prepare("INSERT INTO dersler (ders_adi, ogretmen_id) VALUES (?, ?)");
            $stmt->execute([$ders_adi, $ogretmen_id]);
            $b_stmt = $pdo->prepare("INSERT INTO bildirimler (user_id, baslik, mesaj) VALUES (?, ?, ?)");
            $b_stmt->execute([$ogretmen_id, "Yeni Ders Atandı", "Sistem tarafından size '$ders_adi' dersi tanımlandı."]);
            $mesaj = "✅ Ders oluşturuldu ve öğretmen atandı!";
        }
    }

    if (isset($_POST['ogrenci_kaydet'])) {
        $stmt = $pdo->prepare("INSERT INTO ogrenci_ders (ogrenci_id, ders_id) VALUES (?, ?)");
        $stmt->execute([$_POST['ogrenci_id'], $_POST['ders_id']]);
        $d_stmt = $pdo->prepare("SELECT ders_adi FROM dersler WHERE id = ?");
        $d_stmt->execute([$_POST['ders_id']]);
        $d_adi = $d_stmt->fetchColumn();
        $b_stmt = $pdo->prepare("INSERT INTO bildirimler (user_id, baslik, mesaj) VALUES (?, ?, ?)");
        $b_stmt->execute([$_POST['ogrenci_id'], "Yeni Derse Kaydedildin", "'$d_adi' dersine kaydınız yapıldı."]);
        $mesaj = "✅ Öğrenci başarıyla derse eklendi!";
    }
}

// 3. VERİLERİ ÇEKME
$ogretmen_ders_listesi = $pdo->query("SELECT d.id AS ders_id, d.ders_adi, u.ad_soyad AS hoca_adi FROM dersler d JOIN users u ON d.ogretmen_id = u.id WHERE u.rol = 'ogretmen'")->fetchAll(PDO::FETCH_ASSOC);
$ogretmenler = $pdo->query("SELECT id, ad_soyad FROM users WHERE rol = 'ogretmen'")->fetchAll(PDO::FETCH_ASSOC);
$ogrenciler = $pdo->query("SELECT id, ad_soyad FROM users WHERE rol = 'ogrenci'")->fetchAll(PDO::FETCH_ASSOC);
$dersler = $pdo->query("SELECT id, ders_adi FROM dersler")->fetchAll(PDO::FETCH_ASSOC);
$mevcut_atamalar = $pdo->query("SELECT od.ogrenci_id, od.ders_id, u.ad_soyad, d.ders_adi FROM ogrenci_ders od JOIN users u ON od.ogrenci_id = u.id JOIN dersler d ON od.ders_id = d.id")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['durum'])) {
    if ($_GET['durum'] == 'silindi') $mesaj = "🗑️ Kayıt silindi!";
    if ($_GET['durum'] == 'hoca_silindi') $mesaj = "🗑️ Öğretmen ataması kaldırıldı!";
    if ($_GET['durum'] == 'ders_tamamen_silindi') $mesaj = "🗑️ Ders tamamen silindi!";
}

if (isset($_GET['kesin_sil_id'])) {
    $ders_id = $_GET['kesin_sil_id'];
    $pdo->prepare("DELETE FROM program WHERE ders_id = ?")->execute([$ders_id]);
    $pdo->prepare("DELETE FROM ogrenci_ders WHERE ders_id = ?")->execute([$ders_id]);
    $pdo->prepare("DELETE FROM dersler WHERE id = ?")->execute([$ders_id]);
    header("Location: yonetici_atama.php?durum=ders_tamamen_silindi");
    exit;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetici Paneli - Atama Yönetimi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #f17777, #ffe6c6); margin: 0; }
        .navbar { background: #2a2a2a; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.2); position: relative; z-index: 1000; }
        .logo-image { height: 45px; }
        .logout-btn { background: #ff4d4d; color: white; border: none; border-radius: 8px; padding: 8px 16px; cursor: pointer; font-weight: 500; }
        .page-container { display: flex; min-height: calc(100vh - 75px); }
        .sidebar { width: 250px; background: #3a3a3a; padding: 20px 0; flex-shrink: 0; }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li a { display: flex; align-items: center; padding: 15px 20px; text-decoration: none; color: #ffffff; border-left: 5px solid transparent; transition: 0.3s; }
        .sidebar ul li.active-yonetici a { background-color: #4a4a4a; border-left-color: #ff4d4d; font-weight: bold; }
        
        .main-content { flex-grow: 1; padding: 40px; box-sizing: border-box; }
        .grid-container { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; max-width: 1200px; margin: auto; }
        .card { background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .full { grid-column: 1 / -1; }
        
        h2 { color: #2c3e50; margin-bottom: 20px; font-size: 1.3em; border-left: 5px solid #f17777; padding-left: 10px; }
        input, select, button { width: 100%; padding: 12px; margin-top: 10px; border-radius: 8px; border: 1px solid #ddd; font-size: 0.9em; box-sizing: border-box; }
        button { background: #2a2a2a; color: white; border: none; cursor: pointer; font-weight: bold; transition: 0.3s; }
        button:hover { background: #f17777; }
        .alert { background: #d1edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; font-size: 0.9em; }
        th { background: #f8f9fa; color: #666; }
        .btn-sil { color: #e74c3c; border: 1px solid #e74c3c; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 0.8em; }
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
            <li class="active-yonetici"><a href="yonetici_atama.php">🔗 Atama Yönetimi</a></li>
            <li><a href="yonetici_program.php">⏱ Program Atama</a></li>
            <li><a href="yonetici_odeme.php">💰 Ödeme Takibi</a></li>
            <li><a href="yonetici_ayarlar.php">⚙️ Sistem Ayarları</a></li>
        </ul>
    </div>

    <div class="main-content">
        <?php if($mesaj): ?> <div class="alert"><?= $mesaj ?></div> <?php endif; ?>

        <div class="grid-container">
            <div class="card">
                <h2>📖 Ders & Öğretmen Eşleşmesi</h2>
                <form method="POST">
                    <input type="text" name="yeni_ders_adi" placeholder="Örn: İleri Matematik" required>
                    <select name="ogretmen_id" required>
                        <option value="">Öğretmen Seçiniz...</option>
                        <?php foreach($ogretmenler as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['ad_soyad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="ders_olustur">Dersi ve Hocayı Kaydet</button>
                </form>
            </div>

            <div class="card">
                <h2>🎓 Öğrenci Kaydı</h2>
                <form method="POST">
                    <select name="ogrenci_id" required>
                        <option value="">Öğrenci Seçiniz...</option>
                        <?php foreach($ogrenciler as $o): ?>
                            <option value="<?= $o['id'] ?>"><?= htmlspecialchars($o['ad_soyad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="ders_id" required>
                        <option value="">Ders Seçiniz...</option>
                        <?php foreach($dersler as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['ders_adi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="ogrenci_kaydet" style="background:#27ae60;">Öğrenciyi Derse Ata</button>
                </form>
            </div>

            <div class="card full">
                <h3>👨‍🏫 Aktif Öğretmen-Ders Dağılımı</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Öğretmen Adı</th>
                            <th>Sorumlu Olduğu Ders</th>
                            <th>İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($ogretmen_ders_listesi)): foreach ($ogretmen_ders_listesi as $atama): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($atama['hoca_adi']) ?></strong></td>
                                <td><?= htmlspecialchars($atama['ders_adi']) ?></td>
                                <td>
                                    <a href="?hoca_atama_sil_id=<?= $atama['ders_id'] ?>" class="btn-sil" style="color:#e67e22; border-color:#e67e22;">🔗 Bağı Kopar</a>
                                    <a href="?kesin_sil_id=<?= $atama['ders_id'] ?>" class="btn-sil" onclick="return confirm('Ders silinsin mi?')">🗑️ Sil</a>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="3" style="text-align:center;">Henüz bir öğretmen atanmamış.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card full">
                <h2>📋 Kayıtlı Öğrenciler ve Dersleri</h2>
                <table>
                    <thead>
                        <tr><th>Öğrenci Adı</th><th>Aldığı Ders</th><th>İşlem</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mevcut_atamalar as $kayit): ?>
                            <tr>
                                <td><?= htmlspecialchars($kayit['ad_soyad']) ?></td>
                                <td><?= htmlspecialchars($kayit['ders_adi']) ?></td>
                                <td><a href="?sil_ogrenci_id=<?= $kayit['ogrenci_id'] ?>&sil_ders_id=<?= $kayit['ders_id'] ?>" class="btn-sil" onclick="return confirm('Kaydı silmek istiyor musunuz?')">Sil</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>