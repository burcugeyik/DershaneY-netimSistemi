<?php
session_start();

// GÜVENLİK KONTROLÜ: Sadece 'yonetici' rolüne sahip kullanıcılar girebilir
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'yonetici') {
    header('Location: auth.php');
    exit;
}

$user_name = $_SESSION['user_name'];
$role = $_SESSION['role'];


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

// Hata uyarılarını engellemek için başlangıç değerleri tanımlanır
$ogrenci_sayisi = 0;
$ogretmen_sayisi = 0;
$bekleyen_odeme = "Belirlenmedi"; 

// ==========================================================
// 2. KULLANICI SAYILARINI ÇEKME
// ==========================================================
$sql_users = "SELECT LOWER(rol) AS rol_kucuk, COUNT(*) AS sayi FROM users GROUP BY LOWER(rol)";

try {
    $stmt = $pdo->query($sql_users);
    $sonuclar = $stmt->fetchAll();

    foreach ($sonuclar as $satir) {
        // DB'den gelen rol adını alıyoruz (Hepsi LOWER() ile küçük harf gelmeli)
        $rol_adi = $satir['rol_kucuk']; 
        $sayi_degeri = (int)$satir['sayi'];
        
        // Rol isimlerini sizin veritabanınızdaki TAM DEĞERLERLE karşılaştırıyoruz
        if ($rol_adi === 'öğrenci') { // DİKKAT: 'ö' karakteri kullanıldı
            $ogrenci_sayisi = $sayi_degeri; 
        } elseif ($rol_adi === 'öğretmen') { // DİKKAT: 'ö' karakteri kullanıldı
            $ogretmen_sayisi = $sayi_degeri;
        }
    }
} catch (PDOException $e) {
    error_log("Kullanıcı sayıları sorgu hatası: " . $e->getMessage());
}


// Şifre sıfırlama bekleyenleri çek
$talepler = $pdo->query("SELECT id, ad_soyad, email FROM users WHERE sifre_talebi = 1")->fetchAll();

// Şifre güncelleme işlemi (Formdan gelince çalışacak)
if(isset($_POST['yeni_sifre_ver'])){
    $yeni_hash = password_hash($_POST['yeni_sifre'], PASSWORD_DEFAULT);
    $u_id = $_POST['user_id'];
    
    $update = $pdo->prepare("UPDATE users SET sifre = ?, sifre_talebi = 0 WHERE id = ?");
    $update->execute([$yeni_hash, $u_id]);
    $basari_mesaji = "Şifre başarıyla güncellendi!";
}


?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yönetici Paneli - Yönetim</title>
    
    <style>
        /* ========================================================== */
        /* YÖNETİCİ PANELİ CSS */
        /* ========================================================== */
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
            padding: 15px 30px; /* 20px yerine 30px yaptık */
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
            width: 250px; /* 200px'ten 250px'e büyüttük */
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
        
        /* Sidebar Linkleri ve Stilleri */
        .sidebar ul { list-style: none; padding: 0; margin: 0; }
        .sidebar ul li a { display: flex; align-items: center; padding: 15px 20px; text-decoration: none; color: #ffffff; border-left: 5px solid transparent; transition: 0.3s; }
        .sidebar ul li a:hover { background-color: #555555; border-left-color: #ff4d4d; }
        .sidebar ul li.active-yonetici a { background-color: #4a4a4a; border-left-color: #ff4d4d; font-weight: bold; }
        .sidebar ul li a .menu-icon { font-size: 20px; margin-right: 15px; width: 20px; }
        .sidebar.collapsed ul li a .menu-text { opacity: 0; transition: opacity 0.1s ease-out; }
        .sidebar.collapsed ul li a { justify-content: center; padding: 15px 0; }
        .sidebar.collapsed ul li a .menu-icon { margin-right: 0; }

        /* ANA İÇERİK CONTAINER */
        .main-content {
            flex-grow: 1;
            padding: 30px;
        }
        
        /* YENİ ÜÇ SÜTUNLU DÜZEN */
        .yonetici-content-wrapper {
            display: flex;
            gap: 30px;
            max-width: 1300px; /* Ortalamak için maksimum genişlik */
            margin: 0 auto;
        }
        .yonetici-cards {
            flex-grow: 1; /* Kartların olduğu sol taraf daha esnek ve geniş */
        }
        .yonetici-calendar {
            width: 350px; /* Takvim için sabit genişlik */
            flex-shrink: 0;
        }

        /* Kartları Yan Yana Koyan Grid Yapısı (Küçültür) */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr; /* İki eşit sütun */
            gap: 20px;
            margin-bottom: 20px;
            align-items: stretch; 
        }

        /* Kart Stilleri */
        .card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            padding: 20px;
        }
        .card h3 {
            color: #ff4d4d;
            margin-bottom: 10px;
        }

        /* AYLIK TAKVİM GÖRÜNÜMÜ STİLLERİ */
        .calendar-card {
            padding: 15px;
            height: fit-content; /* Yüksekliği içeriğe göre ayarla */
        }
        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .calendar-header h4 {
            color: #000000ff; 
            font-size: 16px;
        }
        .calendar-header .nav-btn {
            background: #ffffffff;
            color: white;
            border: none;
            padding: 8px 10px;
            cursor: pointer;
            border-radius: 4px;
            transition: 0.2s;
        }
        .calendar-grid-container {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
            font-size: 12px;
            border: 1px solid #ddd;
        }
        .day-name { background-color: #f3f3f3; padding: 5px 0; font-weight: bold; color: #2a2a2a; border-bottom: 1px solid #ddd; }
        .days-container { display: contents; }
        .day-cell { padding: 8px 3px; border-right: 1px solid #eee; border-bottom: 1px solid #eee; cursor: pointer; height: 40px; display: flex; flex-direction: column; align-items: center; justify-content: flex-start; }
        .day-cell:hover:not(.empty) { background-color: #fce7e7; }
        .day-cell.empty { background-color: #fafafa; cursor: default; }
        .day-cell .note-indicator { width: 6px; height: 6px; background-color: #ff4d4d; border-radius: 50%; }
        /* MODAL STİLLERİ */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: #fefefe; margin: 15% auto; padding: 20px; border-radius: 8px; width: 80%; max-width: 400px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .modal-content h4 { color: #ff4d4d; margin-top: 0; }
        .modal-content textarea { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .close-btn { color: #aaa; float: right; font-size: 28px; font-weight: bold; }
        .delete-btn { background-color: #ff4d4d; color: white; border: none; padding: 10px; border-radius: 4px; cursor: pointer; }
        .add-note-btn { background-color: #4a4a4a; color: white; border: none; padding: 10px; border-radius: 4px; cursor: pointer; margin-left: 10px;}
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
                <li class="active-yonetici">
                    <a href="yonetici_dashboard.php">
                        <span class="menu-icon">🏠</span>
                        <span class="menu-text">Yönetim Paneli</span>
                    </a>
                </li>
                <li><a href="yonetici_kullanici_ekle.php"><span class="menu-icon">➕👤</span><span class="menu-text">Kullanıcı Ekle</span></a></li>
                <li><a href="yonetici_sinav_ekle.php"><span class="menu-icon">📅</span><span class="menu-text">Sınav Ekle</span></a></li>
                <li><a href="yonetici_atama.php"><span class="menu-icon">🔗</span> Atama Yönetimi</a></li>
                <li><a href="yonetici_program.php"><span class="menu-icon">⏱</span><span class="menu-text">Program Atama</span></a></li>
                <li><a href="yonetici_odeme.php" class="sidebar-item active">💰 Ödeme Takibi</a></li>                
                <li><a href="yonetici_ayarlar.php"><span class="menu-icon">⚙️</span><span class="menu-text">Sistem Ayarları</span></a></li>
                

            </ul>
        </div>
        
        <div class="main-content">
            <div class="yonetici-content-wrapper"> 
                
                <div class="yonetici-cards">
                    
                    <div class="dashboard-grid"> <div class="card">
                            <h3>Yönetim Özeti</h3>
                            <p>Hoş geldin, <?php echo htmlspecialchars($user_name); ?>! Burası yönetim panelinin ana sayfasıdır.</p>
                            <p>Kullanıcı ekleme ve ödeme takibi işlemlerine sol menüden devam edebilirsiniz.</p>
                        </div>
                        
                        <div class="card">
                                <h3>Genel İstatistikler</h3>
                                <p>Sistemdeki tüm kullanıcı ve finansal verilerin özetidir:</p>
                                <ul>
                                    <li>Toplam Kayıtlı Öğrenci: <?php echo $ogrenci_sayisi; ?></li>
                                    <li>Aktif Öğretmen Kadrosu: <?php echo $ogretmen_sayisi; ?></li>
                                    <li>Bekleyen Ödeme Tutarı: <?php echo $bekleyen_odeme; ?></li>
                                </ul>
                                <p style="margin-top: 15px; color: #ff4d4d; font-weight: bold;">Detaylı raporlar için sol menüdeki Genel Raporlar sayfasını kullanınız.</p>
                            </div>
                        </div>

                    <div class="card">
                        <h3>📢 Genel Duyurular</h3>
                        <textarea id="duyuruTextarea" rows="6" placeholder="Yeni duyurunuzu buraya yazın..."></textarea>
                        <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <span id="saveStatus" style="font-size: 12px; color: #4CAF50;"></span>
                            <button id="saveDuyuruBtn" class="add-note-btn">Duyuruyu Kaydet</button>
                        </div>
                    </div>
                </div>
                
                <div class="yonetici-calendar">
                    
                    <div class="card calendar-card">
                        <h3>📅 Yönetim Takvimi & Notlar</h3>
                        
                        <div class="calendar-header">
                            <button id="prevMonth" class="nav-btn">◀️</button>
                            <h4 id="currentMonthYear">Kasım 2025</h4>
                            <button id="nextMonth" class="nav-btn">▶️</button>
                        </div>

                        <div class="calendar-grid-container">
                            <div class="day-name">Pz</div>
                            <div class="day-name">Pt</div>
                            <div class="day-name">Sa</div>
                            <div class="day-name">Ça</div>
                            <div class="day-name">Pe</div>
                            <div class="day-name">Cu</div>
                            <div class="day-name">Ct</div>
                            
                            <div id="calendarDays" class="days-container">
                                </div>
                        </div>
                    </div>
                    
                </div>
                
            </div> 
        </div>
        
    </div>

    <div id="noteModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h4><span id="modalDate"></span> İçin Yönetici Notu</h4>
            <textarea id="noteTextarea" rows="4" placeholder="Önemli toplantılar, son ödeme tarihleri gibi notları girin..."></textarea>
            <button id="saveNoteBtn" class="add-note-btn">Notu Kaydet</button>
            <button id="deleteNoteBtn" class="delete-btn">Notu Sil</button>
        </div>
    </div>

    <script>
        // ==========================================================
        // AYLIK TAKVİM VE NOT YÖNETİMİ İŞLEVİ (YÖNETİCİ VERSİYONU)
        // ==========================================================
        const calendarDays = document.getElementById('calendarDays');
        const currentMonthYear = document.getElementById('currentMonthYear');
        const prevMonthBtn = document.getElementById('prevMonth');
        const nextMonthBtn = document.getElementById('nextMonth');
        const noteModal = document.getElementById('noteModal');
        const modalDate = document.getElementById('modalDate');
        const noteTextarea = document.getElementById('noteTextarea');
        const saveNoteBtn = document.getElementById('saveNoteBtn');
        const deleteNoteBtn = document.getElementById('deleteNoteBtn');
        const closeModalBtn = document.querySelector('.close-btn');



        const duyuruTextarea = document.getElementById('duyuruTextarea');
        const saveDuyuruBtn = document.getElementById('saveDuyuruBtn');
        const saveStatus = document.getElementById('saveStatus');
        const DUYURU_KEY = 'yoneticiGenelDuyuru'; // localStorage anahtarı

        // Sayfa yüklendiğinde duyuruyu çeker
        function loadDuyuru() {
        const savedDuyuru = localStorage.getItem(DUYURU_KEY);
        if (savedDuyuru) {
           duyuruTextarea.value = savedDuyuru;
        }
}

// Duyuruyu kaydetme işlevi
// Butona basıldığında kaydetme ve başarı mesajı gösterme
if (saveDuyuruBtn) {
    saveDuyuruBtn.onclick = () => {
        const duyuruContent = duyuruTextarea.value.trim();
        localStorage.setItem(DUYURU_KEY, duyuruContent);
        
        // Kullanıcıya başarı mesajı göster
        saveStatus.textContent = 'Kaydedildi (' + new Date().toLocaleTimeString() + ')';
        setTimeout(() => { saveStatus.textContent = ''; }, 3000);
    };
}


// Şimdi, bu fonksiyonların doğru zamanda çağrılması gerekiyor.
// Sizin kodunuzdaki document.addEventListener('DOMContentLoaded', function() { ... } bloğunu buluyoruz:

// ... (Burada sizin var olan document.addEventListener('DOMContentLoaded', function() { satırınız olmalı)

// document.addEventListener('DOMContentLoaded', function() { bloğunun hemen içine şu satırı ekleyin:
// loadDuyuru(); 
// ...


        const MONTHS = ["Ocak", "Şubat", "Mart", "Nisan", "Mayıs", "Haziran", "Temmuz", "Ağustos", "Eylül", "Ekim", "Kasım", "Aralık"];
        // Yöneticinin notları için farklı bir localStorage anahtarı kullanıyoruz
        const NOTES_KEY = 'yoneticiMonthlyNotes'; 
        
        let date = new Date();
        let currentYear = date.getFullYear();
        let currentMonth = date.getMonth();

        const getNotes = () => JSON.parse(localStorage.getItem(NOTES_KEY)) || {};
        const saveNotes = (notes) => localStorage.setItem(NOTES_KEY, JSON.stringify(notes));

        function renderCalendar() {
            currentMonthYear.textContent = `${MONTHS[currentMonth]} ${currentYear}`;
            calendarDays.innerHTML = '';

            const firstDay = new Date(currentYear, currentMonth, 1);
            const lastDay = new Date(currentYear, currentMonth + 1, 0);
            const totalDays = lastDay.getDate();

            let startDayOfWeek = firstDay.getDay();
            if (startDayOfWeek === 0) startDayOfWeek = 7; 
            
            const allNotes = getNotes();

            // Geçmiş ayın boş günleri
            for (let i = 1; i < startDayOfWeek; i++) {
                const cell = document.createElement('div');
                cell.className = 'day-cell empty';
                calendarDays.appendChild(cell);
            }

            // Ayın günlerini ekler
            for (let i = 1; i <= totalDays; i++) {
                const dayKey = `${i}-${currentMonth + 1}-${currentYear}`;
                const currentNote = allNotes[dayKey];

                const cell = document.createElement('div');
                cell.className = 'day-cell';
                
                cell.innerHTML = `<span class="date-number">${i}</span>`;

                if (currentNote) {
                    cell.innerHTML += `<span class="note-indicator" title="${currentNote}"></span>`;
                }

                // Tıklama olayını ekle
                cell.addEventListener('click', () => openModal(dayKey, currentNote));
                calendarDays.appendChild(cell);
            }
        }

        // Modal'ı açan fonksiyon
        function openModal(dateKey, currentNote) {
            modalDate.textContent = dateKey;
            
            noteTextarea.value = currentNote || '';
            
            deleteNoteBtn.style.display = currentNote ? 'inline-block' : 'none';
            
            noteModal.style.display = 'block';
        }

        // Modal Kapatma Olayları
        closeModalBtn.onclick = () => { noteModal.style.display = 'none'; };
        window.onclick = (event) => {
            if (event.target == noteModal) {
                noteModal.style.display = 'none';
            }
        };

        // Not Kaydetme İşlemi
        saveNoteBtn.onclick = () => {
            const dateKey = modalDate.textContent;
            const notes = getNotes();
            const noteContent = noteTextarea.value.trim();

            if (noteContent) {
                notes[dateKey] = noteContent;
            } else {
                delete notes[dateKey];
            }
            
            saveNotes(notes);
            noteModal.style.display = 'none';
            renderCalendar(); // Takvimi yeniden çiz
        };

        // Not Silme İşlemi (Modal içinden)
        deleteNoteBtn.onclick = () => {
            const dateKey = modalDate.textContent;
            const notes = getNotes();
            
            delete notes[dateKey]; // Notu sil
            saveNotes(notes);
            noteModal.style.display = 'none';
            renderCalendar();
        };

        // Ay değiştirme olayları
        prevMonthBtn.onclick = () => {
            currentMonth--;
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            renderCalendar();
        };

        nextMonthBtn.onclick = () => {
            currentMonth++;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            renderCalendar();
        };
        
        // ==========================================================
        // SAYFA YÜKLEME VE MENÜ TOGGLE
        // ==========================================================
        document.addEventListener('DOMContentLoaded', function() {
            loadDuyuru();
            renderCalendar(); 
            
            // MENÜ TOGGLE İŞLEVİ (Mevcut kodunuzdan)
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


<div class="card full" style="margin-top: 30px; border-top: 4px solid #f1c40f;">
    <h3 style="color: #d35400; display: flex; align-items: center; gap: 10px;">
        ⚠️ Şifre Sıfırlama Talepleri
    </h3>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <thead>
                <tr style="background: #fdf2e9; text-align: left;">
                    <th style="padding: 12px; border-bottom: 2px solid #eee;">Ad Soyad</th>
                    <th style="padding: 12px; border-bottom: 2px solid #eee;">E-posta</th>
                    <th style="padding: 12px; border-bottom: 2px solid #eee; text-align: center;">Yeni Şifre Belirle</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($talepler)): ?>
                    <?php foreach($talepler as $t): ?>
                        <tr style="border-bottom: 1px solid #eee; transition: background 0.3s;" onmouseover="this.style.background='#fff9f4'" onmouseout="this.style.background='transparent'">
                            <td style="padding: 12px; font-weight: 500;"><?= htmlspecialchars($t['ad_soyad']) ?></td>
                            
                            <td style="padding: 12px; color: #666;"><?= htmlspecialchars($t['email']) ?></td> 
                            
                            <td style="padding: 12px; text-align: center;">
                                <form method="POST" style="display: flex; justify-content: center; gap: 8px;">
                                    <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                    <input type="text" name="yeni_sifre" placeholder="Yeni Şifre" required 
                                           style="padding: 6px 10px; border: 1px solid #ddd; border-radius: 4px; width: 120px; font-size: 13px;">
                                    <button type="submit" name="yeni_sifre_ver" 
                                            style="background: #f39c12; color: white; border: none; padding: 6px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 12px; transition: 0.3s;">
                                        Güncelle
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" style="padding: 30px; text-align: center; color: #999; font-style: italic;">
                            Henüz bekleyen bir şifre sıfırlama talebi bulunmuyor.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>