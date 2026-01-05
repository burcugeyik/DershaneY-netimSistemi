<?php
// ... PHP kodların (SQL sorguların vb.) aynen kalsın, dokunma ...
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Bağlantı hatası: " . $e->getMessage()); }

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? $_SESSION['ad_soyad'] ?? 'Öğrenci';

$bildirim_sorgu = $pdo->prepare("SELECT * FROM bildirimler WHERE user_id = ? AND durum = 0 ORDER BY created_at DESC");
$bildirim_sorgu->execute([$user_id]);
$bildirimler = $bildirim_sorgu->fetchAll(PDO::FETCH_ASSOC);

$ders_sorgu = $pdo->prepare("SELECT d.ders_adi FROM dersler d JOIN ogrenci_ders od ON d.id = od.ders_id WHERE od.ogrenci_id = ?");
$ders_sorgu->execute([$user_id]);
$ogrenci_dersleri = $ders_sorgu->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Öğrenci Paneli</title>
    <link rel="stylesheet" href="ogrenci_style.css">
</head>
<body>

    <div class="navbar">
        <div class="navbar-left"> 
            <button id="menuToggle" class="menu-toggle-btn">☰</button>
            <img src="bilgi.png" alt="Logo" class="logo-image">
        </div>
        <form method="POST" action="logout.php">
            <button class="logout-btn" type="submit">Çıkış Yap</button>
        </form>
    </div>

    <div class="page-container">
        <div class="sidebar" id="sidebar">
            <ul>
                <li class="active"><a href="dashboard.php"><span class="menu-icon">📚</span> <span class="menu-text">Dersler</span></a></li>
                <li><a href="sinav_tarihleri.php"><span class="menu-icon">📅</span> <span class="menu-text">Sınav Tarihleri</span></a></li>
                <li><a href="sinav_sonuclari.php"><span class="menu-icon">📊</span> <span class="menu-text">Sınav Sonuçları</span></a></li>
                <li><a href="haftalik_program.php"><span class="menu-icon">⏰</span> <span class="menu-text">Haftalık Program</span></a></li>
                <li><a href="ayarlar.php"><span class="menu-icon">⚙️</span> <span class="menu-text">Hesap Ayarları</span></a></li>
            </ul>
        </div>
        
        <div class="main-content-wrapper">
            <div style="width: 100%; max-width: 1400px; margin: 0 auto;">
                
                <div class="card" style="border-left: 5px solid #6a1b9a;">
                    <h2 style="color: #6a1b9a; margin: 0;">Hoş geldin, <?= htmlspecialchars($user_name) ?>! 👋</h2>
                    <p style="margin: 5px 0 0 0; color: #666; font-size: 0.9rem;">Bugün yapacakların için hızlı bir özet burada.</p>
                </div>

                <div class="settings-grid">
                    
                    <div style="display: flex; flex-direction: column;">
                        <div class="card">
                            <h3>📚 Kayıtlı Olduğun Dersler</h3>
                            <div class="ders-listesi">
                                <?php if(!empty($ogrenci_dersleri)): ?>
                                    <?php foreach($ogrenci_dersleri as $ders): ?>
                                        <div style="background:#f3e5f5; padding:12px; margin-bottom:10px; border-radius:12px; border-left:5px solid #6a1b9a; font-weight:600; font-size: 0.9rem;">
                                            📖 <?= htmlspecialchars($ders['ders_adi']); ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="color:#888; font-size:0.85rem;">Henüz bir derse kaydınız bulunmuyor.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        
                        <div class="card" style="margin-bottom: 0;">
                            <h3>🔔 Bildirimler</h3>
                            <?php 
                            $son_iki = array_slice($bildirimler, 0, 2); 
                            if(empty($son_iki)): ?>
                                <p style="color:#999; font-size: 13px;">Yeni bildiriminiz yok.</p>
                            <?php else: ?>
                                <?php foreach($son_iki as $b): ?>
                                    <div style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
                                        <strong style="color: #2196F3; font-size: 0.85rem;"><?= htmlspecialchars($b['baslik']) ?></strong>
                                        <p style="margin: 3px 0; font-size: 12px; color: #555;"><?= htmlspecialchars($b['mesaj']) ?></p>
                                        <a href="bildirim_oku.php?id=<?= $b['id'] ?>" style="color:#e91e63; font-size:11px; text-decoration:none; font-weight:bold;">[Anladım]</a>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <a href="bildirimler.php" style="text-align: center; display: block; margin-top: 5px; font-size: 11px; color: #6a1b9a; text-decoration: none; font-weight: bold;">📂 Tümünü Gör</a>
                        </div>

                        <div class="card">
                            <h3>📅 Kişisel Ajandanız</h3>
                            <form id="noteForm" style="display: flex; flex-direction: column; gap: 8px;">
                                <select id="daySelect" required style="padding: 8px; border-radius: 8px; border: 1px solid #ddd;">
                                    <option value="">-- Gün Seç --</option>
                                    <option value="Pazartesi">Pazartesi</option>
                                    <option value="Salı">Salı</option>
                                    <option value="Çarşamba">Çarşamba</option>
                                    <option value="Perşembe">Perşembe</option>
                                    <option value="Cuma">Cuma</option>
                                    <option value="Cumartesi">Cumartesi</option>
                                    <option value="Pazar">Pazar</option>
                                </select>
                                <input type="text" id="noteInput" placeholder="Notunuzu yazın..." required style="padding: 8px; border-radius: 8px; border: 1px solid #ddd;">
                                <button type="submit" class="logout-btn" style="background:#6a1b9a; width: 100%;">Not Ekle</button>
                            </form>
                            <div id="weeklySchedule" style="margin-top: 15px; font-size: 0.85rem;"></div>
                        </div>

                    </div> </div> </div>
        </div>
    </div>

    <script>
        const noteForm = document.getElementById('noteForm');
        const scheduleList = document.getElementById('weeklySchedule');
        const SCHEDULE_KEY = 'studentWeeklySchedule';

        function loadSchedule() {
            const schedule = JSON.parse(localStorage.getItem(SCHEDULE_KEY)) || [];
            scheduleList.innerHTML = '';
            if (schedule.length === 0) {
                scheduleList.innerHTML = '<p style="color:#999; font-style: italic;">Henüz not eklenmedi.</p>';
                return;
            }
            const dayOrder = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
            schedule.sort((a, b) => dayOrder.indexOf(a.day) - dayOrder.indexOf(b.day));
            
            schedule.forEach((item, index) => {
                const noteItem = document.createElement('div');
                noteItem.style = "background:#f9f9f9; padding:8px; margin-bottom:5px; border-radius:8px; display:flex; justify-content:space-between; align-items:center;";
                noteItem.innerHTML = `
                    <span><strong>${item.day}:</strong> ${item.note}</span>
                    <button data-index="${index}" onclick="deleteNote(event)" style="background:none; border:none; color:red; cursor:pointer; font-weight:bold;">X</button>
                `;
                scheduleList.appendChild(noteItem);
            });
        }

        window.deleteNote = function(event) {
            const index = event.target.getAttribute('data-index');
            let schedule = JSON.parse(localStorage.getItem(SCHEDULE_KEY));
            schedule.splice(index, 1);
            localStorage.setItem(SCHEDULE_KEY, JSON.stringify(schedule));
            loadSchedule();
        }

        noteForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const day = document.getElementById('daySelect').value;
            const note = document.getElementById('noteInput').value;
            const schedule = JSON.parse(localStorage.getItem(SCHEDULE_KEY)) || [];
            schedule.push({ day, note });
            localStorage.setItem(SCHEDULE_KEY, JSON.stringify(schedule));
            document.getElementById('noteInput').value = '';
            document.getElementById('daySelect').value = '';
            loadSchedule();
        });

        document.addEventListener('DOMContentLoaded', function() {
            loadSchedule();
            document.getElementById('menuToggle').onclick = function() {
                document.getElementById('sidebar').classList.toggle('collapsed');
            };
        });
    </script>
</body>
</html>