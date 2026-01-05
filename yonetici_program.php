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
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

$mesaj = "";

// 1. PROGRAMDAN SEANS SİLME
if (isset($_GET['sil_id'])) {
    $stmt = $pdo->prepare("DELETE FROM program WHERE id = ?");
    $stmt->execute([$_GET['sil_id']]);
    header("Location: yonetici_program.php?durum=silindi");
    exit;
}

// 2. PROGRAMA DERS/HOCA SEANSI EKLEME
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['program_ekle'])) {
    $ders_id = $_POST['ders_id'];
    $ogretmen_id = $_POST['ogretmen_id'];
    $gun = $_POST['gun'];
    $gelen_baslangic = $_POST['baslangic']; 
    $gelen_bitis = $_POST['bitis'];

    // --- GELİŞMİŞ ÇAKIŞMA KONTROLÜ ---
    $cakisma_sorgu = $pdo->prepare("SELECT * FROM program 
                                    WHERE gun = ? 
                                    AND ogretmen_id = ? 
                                    AND (
                                        (baslangic_saati <= ? AND bitis_saati > ?) OR 
                                        (baslangic_saati < ? AND bitis_saati >= ?) OR
                                        (? <= baslangic_saati AND ? > baslangic_saati)
                                    )");
    
    $cakisma_sorgu->execute([
        $gun, 
        $ogretmen_id, 
        $gelen_baslangic, $gelen_baslangic, 
        $gelen_bitis, $gelen_bitis, 
        $gelen_baslangic, $gelen_bitis
    ]);
    
    if ($cakisma_sorgu->rowCount() > 0) {
        echo "<script>alert('❌ HATA: Bu öğretmen belirtilen saatte zaten başka bir derste!'); history.back();</script>";
        exit;
    } else {
        $stmt = $pdo->prepare("INSERT INTO program (ders_id, ogretmen_id, gun, baslangic_saati, bitis_saati) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$ders_id, $ogretmen_id, $gun, $gelen_baslangic, $gelen_bitis]);
        header("Location: yonetici_program.php?durum=basarili");
        exit;
    }
}

// Mesaj Kontrolü
if (isset($_GET['durum'])) {
    if ($_GET['durum'] == 'silindi') $mesaj = "🗑️ Seans başarıyla silindi.";
    if ($_GET['durum'] == 'basarili') $mesaj = "✅ Yeni seans başarıyla eklendi.";
}

// 3. VERİLERİ ÇEKME
$dersler = $pdo->query("SELECT id, ders_adi FROM dersler")->fetchAll(PDO::FETCH_ASSOC);
$ogretmenler = $pdo->query("SELECT id, ad_soyad FROM users WHERE rol = 'ogretmen'")->fetchAll(PDO::FETCH_ASSOC);
$program_listesi = $pdo->query("SELECT p.*, d.ders_adi, u.ad_soyad as hoca_adi 
                                FROM program p 
                                JOIN dersler d ON p.ders_id = d.id 
                                JOIN users u ON p.ogretmen_id = u.id
                                ORDER BY FIELD(p.gun, 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'), p.baslangic_saati")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetici Paneli - Program Yönetimi</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #f17777, #ffe6c6); 
            margin: 0; 
        }
        .navbar { 
            background: #2a2a2a; 
            color: white; 
            padding: 15px 30px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.2); 
            position: relative; 
            z-index: 1000; 
        }
        .logo-image { 
            height: 45px; 
        }
        .logout-btn { 
            background: #ff4d4d; 
            color: white; 
            border: none; 
            border-radius: 8px; 
            padding: 8px 16px; 
            cursor: pointer; 
            font-weight: 500; 
        }
        .page-container { 
            display: flex; 
            min-height: calc(100vh - 75px); 
        }
        .sidebar { 
            width: 250px; 
            background: #3a3a3a; 
            padding: 20px 0; 
            flex-shrink: 0; 
        }
        .sidebar ul { 
            list-style: none; 
            padding: 0; 
            margin: 0; 
        }
        .sidebar ul li a { 
            display: flex; 
            align-items: center; 
            padding: 15px 20px; 
            text-decoration: none; 
            color: #ffffff; 
            border-left: 5px solid transparent; 
            transition: 0.3s; 
        }
        .sidebar ul li.active-yonetici a {
             background-color: #4a4a4a; 
             border-left-color: #ff4d4d; 
             font-weight: bold; 
            }
        
        .main-content { 
            flex-grow: 1; 
            padding: 40px; 
            box-sizing: border-box; 
        }
        .card { 
            background: white; 
            padding: 25px; 
            border-radius: 15px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
            margin-bottom: 25px; 
            max-width: 1000px; 
        }
        
        h2, h3 { 
            color: #2c3e50; 
            margin-top: 0; 
            border-left: 5px solid #f17777; 
            padding-left: 10px; 
        }
        label { 
            font-size: 0.9em; 
            font-weight: 600; 
            color: #555; 
            display: block; 
            margin-top: 10px; 
        }
        select, input, button { 
            width: 100%; 
            padding: 12px; 
            margin-top: 5px; 
            border-radius: 8px; 
            border: 1px solid #ddd; 
            font-size: 0.9em; 
            box-sizing: border-box; 
        }
        button { 
            background: #2a2a2a; 
            color: white; 
            border: none; 
            font-weight: bold; 
            cursor: pointer; 
            transition: 0.3s; 
            margin-top: 20px; 
        }
        button:hover { 
            background: #f17777; 
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
        }
        th, td { 
            padding: 12px; 
            border-bottom: 1px solid #eee; 
            text-align: left; 
            font-size: 0.9em; 
        }
        th { 
            background: #f8f9fa; 
            color: #666;
        }
        .mesaj { 
            padding: 15px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            font-weight: bold; 
            text-align: center; 
        }
        .btn-sil { 
            color: #ff4d4d; 
            text-decoration: none; 
            font-weight: bold; 
            border: 1px solid #ff4d4d; 
            padding: 5px 10px; 
            border-radius: 5px; 
            font-size: 0.8em; 
        }
        .btn-sil:hover { 
            background: #ff4d4d; 
            color: white; 
        }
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
            <li class="active-yonetici"><a href="yonetici_program.php">⏱ Program Atama</a></li>
            <li><a href="yonetici_odeme.php">💰 Ödeme Takibi</a></li>
            <li><a href="yonetici_ayarlar.php">⚙️ Sistem Ayarları</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="card">
            <h2>⏰ Yeni Ders Seansı Tanımla</h2>
            <?php if($mesaj): ?>
                <div class="mesaj" style="<?= strpos($mesaj, '❌') !== false ? 'background:#f8d7da;color:#721c24;' : 'background:#d4edda;color:#155724;' ?>">
                    <?= $mesaj ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label>Ders:</label>
                        <select name="ders_id" required>
                            <?php foreach($dersler as $d): ?> <option value="<?= $d['id'] ?>"><?= $d['ders_adi'] ?></option> <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Öğretmen:</label>
                        <select name="ogretmen_id" required>
                            <?php foreach($ogretmenler as $o): ?> <option value="<?= $o['id'] ?>"><?= $o['ad_soyad'] ?></option> <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <label>Gün:</label>
                <select name="gun" required>
                    <option value="Pazartesi">Pazartesi</option><option value="Salı">Salı</option><option value="Çarşamba">Çarşamba</option>
                    <option value="Perşembe">Perşembe</option><option value="Cuma">Cuma</option><option value="Cumartesi">Cumartesi</option>
                </select>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-top: 10px;">
                    <div>
                        <label>Başlangıç:</label>
                        <input type="time" name="baslangic" required>
                    </div>
                    <div>
                        <label>Bitiş:</label>
                        <input type="time" name="bitis" required>
                    </div>
                </div>
                <button type="submit" name="program_ekle">Seansı Programa Ekle</button>
            </form>
        </div>

        <div class="card">
            <h3>📋 Mevcut Seanslar ve Hoca Dağılımı</h3>
            <table>
                <thead>
                    <tr>
                        <th>Gün</th>
                        <th>Ders</th>
                        <th>Öğretmen</th>
                        <th>Saat Aralığı</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($program_listesi as $p): ?>
                        <tr>
                            <td><strong><?= $p['gun'] ?></strong></td>
                            <td><?= htmlspecialchars($p['ders_adi']) ?></td>
                            <td><?= htmlspecialchars($p['hoca_adi']) ?></td>
                            <td><?= substr($p['baslangic_saati'],0,5) ?> - <?= substr($p['bitis_saati'],0,5) ?></td>
                            <td><a href="?sil_id=<?= $p['id'] ?>" class="btn-sil" onclick="return confirm('Bu seansı programdan silmek istediğinize emin misiniz?')">Sil</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>