<?php
session_start();

// ==========================================================
// PDO VERİTABANI BAĞLANTISI
// ==========================================================
$host = '127.0.0.1';
$db = 'dershane'; // Veritabanı adınız
$user = 'root';
$pass = ''; // MySQL şifreniz
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Bağlantı hatası olursa direkt kullanıcıyı bilgilendir
    die("Veritabanına bağlanılamadı: " . $e->getMessage());
}



// ==========================================================
// 2. İSTATİSTİK VERİLERİNİ ÇEKME
// ==========================================================

$ogrenci_sayisi = 0;
$ogretmen_sayisi = 0;
$bekleyen_odeme = "Bilinmiyor"; // Ödeme tablosu olmadığı için şimdilik sabit

// a) Kullanıcı sayılarını çekmek için tek bir sorgu (GROUP BY kullanarak)
$sql_users = "SELECT rol, COUNT(*) AS sayi FROM users GROUP BY rol";

try {
    $stmt = $pdo->query($sql_users);
    $sonuclar = $stmt->fetchAll();

    foreach ($sonuclar as $satir) {
        if ($satir['rol'] === 'ogrenci') {
            $ogrenci_sayisi = $satir['sayi'];
        } elseif ($satir['rol'] === 'ogretmen') {
            $ogretmen_sayisi = $satir['sayi'];
        }
        // Yönetici sayısı burada gösterilmedi, ancak diğer roller çekilmiştir.
    }
} catch (PDOException $e) {
    // Sorgu hatası oluşursa, sayıları sıfırda tut
    // Bu, tablo adının (users) veya sütun adının (rol) hatalı olduğu anlamına gelebilir.
    error_log("Kullanıcı sayıları sorgu hatası: " . $e->getMessage());
}

// NOT: Ödeme takibi için 'ödemeler' tablosu gereklidir. Şimdilik sabit tuttuk.



// ==========================================================
// GİRİŞ İŞLEMLERİ
// ==========================================================

$hata_mesaji = '';
$dogrulama_basarili = false;
$user_id = null;
$kullanici_adi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verileri temizle
    $email = trim($_POST['email'] ?? '');
    $sifre = trim($_POST['sifre'] ?? '');
    $secilen_rol = trim($_POST['role'] ?? '');
    
    // SQL Sorgusu: Tablo adı (users) ve sütun adları (ad_soyad, sifre, rol) kesinleştirildi.
    $sql = "SELECT id, ad_soyad, sifre FROM users WHERE email = :email AND rol = :rol";
    
    try {
        $stmt = $pdo->prepare($sql);
        
        $stmt->bindParam(':email', $email); 
        $stmt->bindParam(':rol', $secilen_rol); 
        $stmt->execute();
        
        $user_data = $stmt->fetch();

        if ($user_data) {
            
            // Şifre Kontrolü: Düz metin şifreler için basit karşılaştırma
            if ($sifre === $user_data['sifre']) { 
                 
                $dogrulama_basarili = true;
                $user_id = $user_data['id'];
                $kullanici_adi = $user_data['ad_soyad'];
                
            } else {
                // Şifre yanlışsa
                $hata_mesaji = 'Hatalı şifre.';
            }
            
        } else {
            // E-posta veya rol ile eşleşen kayıt bulunamadı
            $hata_mesaji = 'Kullanıcı veya rol bulunamadı.';
        }

    } catch (PDOException $e) {
        // SQL Sorgusu hatası (Örneğin tablo/sütun adı yanlışsa)
        $hata_mesaji = 'Veritabanı hatası: Sorgu yürütülemedi.';
    }

    if ($dogrulama_basarili) {
        // Oturum değişkenlerini DB'den gelen verilerle ayarla
        $_SESSION['user_id'] = $user_id; 
        $_SESSION['user_name'] = $kullanici_adi;
        $_SESSION['role'] = $secilen_rol;
        
        // Rol bazlı yönlendirme
        if ($secilen_rol === 'ogrenci') {
            header('Location: dashboard.php'); 
        } elseif ($secilen_rol === 'ogretmen') {
            header('Location: ogretmen_dashboard.php'); 
        } elseif ($secilen_rol === 'yonetici') {
            header('Location: yonetici_dashboard.php'); 
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Giriş Yap - Dershane Yönetim Sistemi</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #77b2f1, #ecd7ff);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .login-container {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            width: 350px;
            text-align: center;
        }
        .login-container h1 {
            color: #080d61;
            margin-bottom: 25px;
            font-size: 28px;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
        }
        .login-btn {
            width: 100%;
            padding: 12px;
            background: #6a1b9a;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .login-btn:hover {
            background: #4a148c;
        }
        .error-message {
            color: #d32f2f;
            margin-bottom: 15px;
            font-weight: 500;
        }
        .logo-text {
            color: #080d61;
            font-size: 20px;
            margin-bottom: 15px;
            font-weight: 700;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="logo-text">Bilgi Köprüsü Eğitim Kurumları</div>
        <h1>Giriş Yap</h1>

        <?php if ($hata_mesaji): ?>
            <p class="error-message"><?php echo htmlspecialchars($hata_mesaji); ?></p>
        <?php endif; ?>

        <form method="POST" action="auth.php">
            
            <div class="form-group">
                <label for="role">Giriş Türü</label>
                <select id="role" name="role" required>
                    <option value="">-- Rol Seçiniz --</option>
                    <option value="ogrenci">Öğrenci Girişi</option>
                    <option value="ogretmen">Öğretmen Girişi</option>
                    <option value="yonetici">Yönetici Girişi</option>
                </select>
            </div>

            <div class="form-group">
                <label for="email">E-posta</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="sifre">Şifre</label>
                <input type="password" id="sifre" name="sifre" required>
            </div>

            <button type="submit" class="login-btn">Giriş Yap</button>
            <a href="sifre_talep_et.php" style="font-size: 13px; color: #666;">Şifremi Unuttum? (Yöneticiye Bildir)</a>

        </form>
    </div>

</body>
</html>