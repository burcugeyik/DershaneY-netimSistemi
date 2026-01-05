<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ogretmen') { header('Location: auth.php'); exit; }

$user_id = $_SESSION['user_id'];
$mesaj = "";
$mesaj_durum = "";

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

// 1. ÖĞRETMENİN KİŞİSEL BİLGİLERİNİ ÇEK
$sorgu_user = $pdo->prepare("SELECT ad_soyad, email, rol FROM users WHERE id = ?");
$sorgu_user->execute([$user_id]);
$user_bilgi = $sorgu_user->fetch(PDO::FETCH_ASSOC);

// 2. HAFTALIK DERS SAATİ HESAPLAMA
$sorgu_saat = $pdo->prepare("SELECT baslangic_saati, bitis_saati FROM program WHERE ogretmen_id = ?");
$sorgu_saat->execute([$user_id]);
$programlar = $sorgu_saat->fetchAll(PDO::FETCH_ASSOC);

$toplam_dakika = 0;
foreach ($programlar as $p) {
    $baslangic = strtotime($p['baslangic_saati']);
    $bitis = strtotime($p['bitis_saati']);
    $toplam_dakika += ($bitis - $baslangic) / 60;
}
$toplam_saat = floor($toplam_dakika / 60);
$kalan_dakika = $toplam_dakika % 60;

// 3. ŞİFRE GÜNCELLEME İŞLEMİ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sifre_guncelle'])) {
    $yeni_sifre = $_POST['yeni_sifre'];
    if (!empty($yeni_sifre)) {
        $stmt = $pdo->prepare("UPDATE users SET sifre = ? WHERE id = ?");
        $stmt->execute([$yeni_sifre, $user_id]);
        $mesaj = "✅ Şifreniz başarıyla güncellendi.";
    }
}

// 4. YÖNETİCİYE MESAJ GÖNDERME
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mesaj_gonder'])) {
    $talep_metni = $_POST['talep_metni'];
    if (!empty($talep_metni)) {
        $stmt_msg = $pdo->prepare("INSERT INTO yonetici_mesajlar (gonderen_id, mesaj_metni) VALUES (?, ?)");
        if ($stmt_msg->execute([$user_id, $talep_metni])) {
            $mesaj_durum = "🚀 Mesajınız yöneticiye iletildi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Ayarlar - Profilim</title>
    <link rel="stylesheet" href="ogretmen_style.css">
    <style>
        .settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; width: 100%; margin-bottom: 20px; }
        .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
        .info-row strong { color: #e91e63; }
        .badge-saat { background: #6a1b9a; color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-left"> 
            <button id="menuToggle" class="menu-toggle-btn">☰</button>
            <img src="bilgi.png" alt="Logo" style="height: 45px;">
        </div>
        <form method="POST" action="logout.php"><button class="logout-btn" type="submit">Çıkış Yap</button></form>
    </div>

    <div class="page-container">
        <div class="sidebar" id="sidebar">
            <ul>
                <li><a href="ogretmen_dashboard.php"><span class="menu-icon">🏠</span> <span class="menu-text">Ana Sayfa</span></a></li>
                <li><a href="ogretmen_dersler.php"><span class="menu-icon">📚</span> <span class="menu-text">Derslerim</span></a></li>
                <li><a href="not_giris.php"><span class="menu-icon">📝</span> <span class="menu-text">Not Girişi</span></a></li>
                <li><a href="ogrenci_listesi.php"><span class="menu-icon">🧑‍🎓</span> <span class="menu-text">Öğrenci Listesi</span></a></li>
                <li class="active"><a href="ogretmen_ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Ayarlar</span></a></li>
            </ul>
        </div>

        <div class="main-content-wrapper">
    <div style="padding-top: 40px; padding-left: 80px; padding-right: 20px; width: 100%; max-width: 1500px; box-sizing: border-box;">
        
        <div class="settings-grid">
            <div class="card">
                <h3>👤 Profil Bilgileri</h3>
                <div class="info-row"><span>Ad Soyad:</span> <strong><?= htmlspecialchars($user_bilgi['ad_soyad']) ?></strong></div>
                <div class="info-row"><span>E-posta:</span> <strong><?= htmlspecialchars($user_bilgi['email']) ?></strong></div>
                <div class="info-row"><span>Haftalık Yük:</span> <span class="badge-saat"><?= $toplam_saat ?>s <?= $kalan_dakika ?>dk</span></div>
                <p style="font-size: 0.75rem; color: #888; margin-top: 20px;">* Hata varsa yöneticiye bildirin.</p>
            </div>

            <div class="card">
                <h3>🔒 Güvenlik Ayarları</h3>
                <?php if($mesaj) echo "<p style='color:green; font-size:0.8rem;'>$mesaj</p>"; ?>
                <form method="POST">
                    <input type="password" name="yeni_sifre" placeholder="Yeni Şifre" required style="width:100%; padding:8px; margin-bottom:10px; border:1px solid #ddd; border-radius:5px;">
                    <button type="submit" name="sifre_guncelle" class="logout-btn" style="width:100%; background: #e91e63;">Güncelle</button>
                </form>
            </div>
        </div>

        <div class="card" style="border-top: 4px solid #6a1b9a;">
            <h3 style="margin-bottom: 10px;">📩 Yönetici ile İletişime Geç</h3>
            <?php if($mesaj_durum) echo "<p style='color:#01579b; font-size:0.8rem;'>$mesaj_durum</p>"; ?>
            <form method="POST" style="display: flex; gap: 15px; align-items: flex-end;">
                <textarea name="talep_metni" placeholder="Mesajınızı buraya yazın..." required 
                    style="flex: 1; height: 80px; padding: 12px; border-radius: 10px; border: 1px solid #ddd; resize: none; font-family: inherit;"></textarea>
                <button type="submit" name="mesaj_gonder" class="logout-btn" style="width: 150px; height: 80px; background: #6a1b9a;">Gönder</button>
            </form>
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