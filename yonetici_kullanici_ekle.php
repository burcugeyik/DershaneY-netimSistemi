<?php
session_start();

// GÜVENLİK KONTROLÜ
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'yonetici') {
    header('Location: auth.php');
    exit;
}

// ==========================================================
// PDO VERİTABANI BAĞLANTISI (auth.php'den kopyalandı)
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
    die("Veritabanına bağlanılamadı: " . $e->getMessage());
}

// ==========================================================
// MESAJ DEĞİŞKENLERİNİ BAŞLANGIÇTA TANIMLAMA (Hata Çözümü)
// ==========================================================
$hata_mesaji = '';
$basari_mesaji = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Gelen Verileri Al ve Temizle
    $ad_soyad = trim($_POST['ad_soyad'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sifre = trim($_POST['sifre'] ?? '');
    $rol = trim($_POST['rol'] ?? '');

    // 2. Zorunlu Alan Kontrolü
    if (empty($ad_soyad) || empty($email) || empty($sifre) || empty($rol)) {
        $hata_mesaji = 'Lütfen tüm alanları doldurun.';
    } else {
        
        // 3. Şifreyi Güvenli Hale Getirme (HASHLEME)

        // --- YENİ HALİ (Düz Metin) ---
        $hashed_sifre = $sifre; // Şifreyi olduğu gibi al, hiçbir işlem yapma.
        
        
        // 4. Veritabanı Kayıt İşlemi (users tablosuna)
        $sql = "INSERT INTO users (ad_soyad, email, sifre, rol, created_at) VALUES (:ad_soyad, :email, :sifre, :rol, NOW())";
        
        try {
            $stmt = $pdo->prepare($sql);
            
            $stmt->bindParam(':ad_soyad', $ad_soyad);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':sifre', $hashed_sifre);
            $stmt->bindParam(':rol', $rol);

            $stmt->execute();
            
            // ==========================================================
            // YENİ EKLEDİĞİMİZ KISIM: OTOMATİK ÖDEME KAYDI
            // ==========================================================
            if ($rol === 'ogrenci') {
    try {
        $yeni_ogrenci_id = $pdo->lastInsertId();
        
        // Senin tablo sütunlarına (ogrenci_id, miktar) göre güncelledik
        $odeme_sql = "INSERT INTO odemeler (ogrenci_id, miktar, aciklama) VALUES (?, 0, 'İlk Kayıt')";
        $pdo->prepare($odeme_sql)->execute([$yeni_ogrenci_id]);
        
    } catch (PDOException $e) {
        // Hata alırsan burası çalışır ve sana hangi sütunda sorun olduğunu söyler
        $hata_mesaji = "Kullanıcı eklendi ama ödeme kaydı oluşmadı: " . $e->getMessage();
    }
}
            
           
            
            $basari_mesaji = "Kullanıcı ($ad_soyad - $rol) başarıyla sisteme eklendi! Şifresi: (Hashlenmiş)";

        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { 
                 $hata_mesaji = "Bu e-posta adresi ($email) zaten sistemde kayıtlı.";
            } else {
                 $hata_mesaji = "Kayıt sırasında bir veritabanı hatası oluştu. (Hata Kodu: " . $e->getCode() . ")";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetici Paneli - Kullanıcı Ekle</title>
    <style>
        /* ================================================================= */
        /* YÖNETİCİ DASHBOARD CSS KODUNUN TAMAMI BURAYA GELECEK! */
        /* ================================================================= */
        
        /* Genel Stil ve Yönetici Renk Paleti */
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f17777ff, #ffe6c6ff);
            margin: 0;
            color: #333;
        }

        /* Navbar */
        .navbar {
            background: #2a2a2aff;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .navbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .logo-image {
            height: 45px;
            width: auto;
            display: block;
        }
        .logout-btn {
            background: #ff4d4d;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            cursor: pointer;
            transition: 0.3s;
        }
        .logout-btn:hover {
            background: #cc0000;
        }
        .menu-toggle-btn {
            background: transparent;
            color: white;
            border: none;
            font-size: 24px;
            cursor: pointer;
            transition: transform 0.3s;
        }

        /* Sayfa Yapısı */
        .page-container {
            display: flex;
            min-height: calc(100vh - 75px);
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #3a3a3aff;
            padding: 20px 0;
            box-shadow: 2px 0 5px rgba(0,0,0,0.2);
            flex-shrink: 0;
            transition: width 0.3s ease-in-out;
            overflow-x: hidden;
        }
        .sidebar.collapsed {
            width: 80px;
        }
        
        /* Sidebar Linkleri */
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
            transition: background-color 0.3s, border-left-color 0.3s;
        }
        .sidebar ul li a:hover {
            background-color: #555555;
            border-left-color: #ff4d4d;
        }
        
        /* AKTİF YÖNETİCİ MENÜ ÖĞESİ (Bu sayfa aktif) */
        .sidebar ul li.active-yonetici a {
            background-color: #4a4a4a;
            border-left-color: #ff4d4d;
            font-weight: bold;
        }

        /* Sidebar İkon ve Metin */
        .sidebar ul li a .menu-icon {
            font-size: 20px;
            margin-right: 15px;
            width: 20px;
        }
        .sidebar.collapsed ul li a .menu-text {
            opacity: 0;
            transition: opacity 0.1s ease-out;
        }
        .sidebar.collapsed ul li a {
            justify-content: center;
            padding: 15px 0;
        }
        .sidebar.collapsed ul li a .menu-icon {
            margin-right: 0;
        }

        /* Ana İçerik */
        .main-content {
            flex-grow: 1;
            padding: 30px;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            padding: 25px;
            margin-bottom: 20px;
        }
        .card h3 {
            color: #ff4d4d;
            margin-bottom: 10px;
        }
        
        /* Form Stilleri */
        .form-card {
            max-width: 600px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .submit-btn {
            background-color: #ff4d4d;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .submit-btn:hover {
            background-color: #cc0000;
        }
    </style>
</head>
<body>

    <div class="navbar">
        <div class="navbar-left"> 
            <button id="menuToggle" class="menu-toggle-btn">☰</button>
            <div class="navbar-logo">
                <img src="bilgi.png" alt="Logo" class="logo-image">
            </div>
        </div>
        
        <form method="POST" action="logout.php">
            <button class="logout-btn" type="submit">Çıkış Yap</button>
        </form>
    </div>

    <div class="page-container">

        <div class="sidebar" id="sidebar">
            <ul>
                <li><a href="yonetici_dashboard.php"><span class="menu-icon">🏠</span><span class="menu-text">Yönetim Paneli</span></a></li>
                <li class="active-yonetici">
                    <a href="yonetici_kullanici_ekle.php">
                        <span class="menu-icon">➕👤</span>
                        <span class="menu-text">Kullanıcı Ekle</span>
                    </a>
                </li>
                <li><a href="yonetici_sinav_ekle.php"><span class="menu-icon">📅</span><span class="menu-text">Sınav Ekle</span></a></li>
                <li><a href="yonetici_atama.php"><span class="menu-icon">🔗</span> Atama Yönetimi</a></li>
                <li><a href="yonetici_program.php"><span class="menu-icon">⏱</span><span class="menu-text">Program Atama</span></a></li>
                <li><a href="yonetici_odeme.php"><span class="menu-icon">💰</span><span class="menu-text">Ödeme Takibi</span></a></li>
                <li><a href="yonetici_ayarlar.php"><span class="menu-icon">⚙️</span><span class="menu-text">Sistem Ayarları</span></a></li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="card form-card">
                <h3>Yeni Kullanıcı Kaydı</h3>
                
                <?php if ($basari_mesaji): ?>
                    <div style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                        <?php echo htmlspecialchars($basari_mesaji); ?>
                    </div>
                <?php endif; ?>

                <?php if ($hata_mesaji): ?>
                    <div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                        <?php echo htmlspecialchars($hata_mesaji); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="yonetici_kullanici_ekle.php">
                    <div class="form-group">
                        <label for="ad_soyad">Adı Soyadı:</label>
                        <input type="text" id="ad_soyad" name="ad_soyad" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">E-posta:</label>
                        <input type="email" id="email" name="email" required>
                    </div>

                    <div class="form-group">
                        <label for="sifre">Şifre:</label>
                        <input type="password" id="sifre" name="sifre" required>
                    </div>

                    <div class="form-group">
                        <label for="rol">Rol:</label>
                        <select id="rol" name="rol" required>
                            <option value="">-- Rol Seçiniz --</option>
                            <option value="ogrenci">Öğrenci</option>
                            <option value="ogretmen">Öğretmen</option>
                            <option value="yonetici">Yönetici</option>
                        </select>
                    </div>

                    <button type="submit" class="submit-btn">Kullanıcıyı Kaydet</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButton = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            const menuStatusKey = 'isSidebarCollapsed';

            const isCollapsed = localStorage.getItem(menuStatusKey);

            if (isCollapsed === 'true') {
                sidebar.classList.add('collapsed');
            } else {
                sidebar.classList.remove('collapsed');
            }

            toggleButton.addEventListener('click', function() {
                sidebar.classList.toggle('collapsed');
                const isNowCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem(menuStatusKey, isNowCollapsed);
            });
        });
    </script>
</body>
</html>