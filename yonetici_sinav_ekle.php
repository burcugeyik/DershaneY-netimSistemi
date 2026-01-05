<?php
session_start();

// GÜVENLİK KONTROLÜ
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'yonetici') {
    header('Location: auth.php');
    exit;
}

// 1. VERİTABANI BAĞLANTISI
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Bağlantı hatası: " . $e->getMessage());
}

$mesaj = "";

// 2. SINAV KAYDETME İŞLEMİ
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['sinav_kaydet'])) {
    $ders_id = $_POST['ders_id'];
    $konu    = $_POST['konu'];
    $tarih   = $_POST['tarih'];
    $saat    = $_POST['saat'];
    $sure    = $_POST['sure'];

    if (!empty($ders_id) && !empty($konu)) {
        $sql = "INSERT INTO sinavlar (ders_id, konu, tarih, saat, sure) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$ders_id, $konu, $tarih, $saat, $sure])) {
            $mesaj = "<div style='background:#d4edda; color:#155724; padding:12px; border-radius:8px; margin-bottom:15px; border:1px solid #c3e6cb;'>✅ Sınav başarıyla kaydedildi!</div>";
        }
    }
}

// 3. VERİLERİ ÇEKME
$dersler = $pdo->query("SELECT * FROM dersler ORDER BY ders_adi ASC")->fetchAll(PDO::FETCH_ASSOC);
$sinavlar = $pdo->query("SELECT s.*, d.ders_adi FROM sinavlar s JOIN dersler d ON s.ders_id = d.id ORDER BY s.tarih DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetici Paneli - Sınav Planlama</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #f17777, #ffe6c6); margin: 0; color: #333; }
        
        /* NAVBAR */
        .navbar { 
            background: #2a2a2a; color: white; padding: 15px 30px; 
            display: flex; justify-content: space-between; align-items: center; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.2); 
        }
        .navbar-left { display: flex; align-items: center; gap: 15px; }
        .logo-image { height: 45px; }
        .logout-btn { 
            background: #ff4d4d; color: white; border: none; border-radius: 8px; 
            padding: 8px 16px; cursor: pointer; transition: 0.3s; font-weight: 500; 
        }
        .menu-toggle-btn { background: transparent; color: white; border: none; font-size: 24px; cursor: pointer; }

        /* SAYFA YAPISI */
        .page-container { display: flex; min-height: calc(100vh - 75px); }
        
        /* SIDEBAR */
        .sidebar { width: 250px; background: #3a3a3a; padding: 20px 0; flex-shrink: 0; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li a { 
            display: flex; align-items: center; padding: 15px 20px; 
            text-decoration: none; color: #ffffff; border-left: 5px solid transparent; transition: 0.3s; 
        }
        .sidebar ul li a:hover, .sidebar ul li.active-yonetici a { 
            background-color: #4a4a4a; border-left-color: #ff4d4d; font-weight: bold; 
        }
        .menu-icon { margin-right: 15px; font-size: 18px; }

        /* İÇERİK ALANI */
        .main-content { flex-grow: 1; padding: 40px; }
        .dashboard-grid { display: grid; grid-template-columns: 350px 1fr; gap: 25px; align-items: start; }
        
        .card { background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 25px; }
        .card h3 { margin-top: 0; color: #ff4d4d; border-bottom: 2px solid #fdf2e9; padding-bottom: 10px; margin-bottom: 20px; }
        
        label { display: block; margin-top: 15px; font-size: 12px; color: #666; font-weight: bold; text-transform: uppercase; }
        input, select { 
            width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #ddd; 
            border-radius: 8px; box-sizing: border-box; font-family: inherit; 
        }
        .btn-kaydet { 
            margin-top: 25px; background: #333; color: white; border: none; 
            padding: 15px; width: 100%; border-radius: 8px; cursor: pointer; 
            font-weight: bold; transition: 0.3s; 
        }
        .btn-kaydet:hover { background: #ff4d4d; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #f8f9fa; padding: 12px; font-size: 12px; color: #888; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; }
    </style>
</head>
<body>

<div class="navbar">
    <div class="navbar-left"> 
        <button class="menu-toggle-btn">☰</button>
        <div class="navbar-logo"><img src="bilgi.png" alt="Logo" class="logo-image"></div>
    </div>
    <form method="POST" action="logout.php"><button class="logout-btn" type="submit">Çıkış Yap</button></form>
</div>

<div class="page-container">
    <div class="sidebar">
        <ul>
            <li><a href="yonetici_dashboard.php"><span class="menu-icon">🏠</span> Yönetim Paneli</a></li>
            <li><a href="yonetici_kullanici_ekle.php"><span class="menu-icon">👤</span> Kullanıcı Ekle</a></li>
            <li class="active-yonetici"><a href="yonetici_sinav_ekle.php"><span class="menu-icon">📅</span> Sınav Planlama</a></li>
            <li><a href="yonetici_atama.php"><span class="menu-icon">🔗</span> Atama Yönetimi</a></li>
            <li><a href="yonetici_program.php"><span class="menu-icon">⏱</span> Program Atama</a></li>
            <li><a href="yonetici_odeme.php"><span class="menu-icon">💰</span> Ödeme Takibi</a></li>                
            <li><a href="yonetici_ayarlar.php"><span class="menu-icon">⚙️</span> Sistem Ayarları</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="dashboard-grid">
            <div class="card">
                <h3>Sınav Tanımla</h3>
                <?= $mesaj ?>
                <form method="POST">
                    <label>DERS SEÇİN</label>
                    <select name="ders_id" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach($dersler as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['ders_adi']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>SINAV KONUSU</label>
                    <input type="text" name="konu" required>

                    <label>TARİH</label>
                    <input type="date" name="tarih" required>

                    <label>SAAT</label>
                    <input type="time" name="saat" required>

                    <label>SÜRE (DK)</label>
                    <input type="text" name="sure" placeholder="Örn: 40" required>

                    <button type="submit" name="sinav_kaydet" class="btn-kaydet">SİSTEME KAYDET</button>
                </form>
            </div>

            <div class="card">
                <h3>Planlanmış Sınavlar</h3>
                <table>
                    <thead>
                        <tr><th>DERS</th><th>KONU</th><th>TARİH / SAAT</th><th>SÜRE</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($sinavlar as $s): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($s['ders_adi']) ?></strong></td>
                            <td><?= htmlspecialchars($s['konu']) ?></td>
                            <td><?= date('d.m.Y', strtotime($s['tarih'])) ?> - <?= substr($s['saat'], 0, 5) ?></td>
                            <td><?= htmlspecialchars($s['sure']) ?> dk</td>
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