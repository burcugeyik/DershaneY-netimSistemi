<?php
session_start();
// Güvenlik: Giriş yapmamışsa at
if (!isset($_SESSION['user_id'])) { header('Location: auth.php'); exit; }

$user_id = $_SESSION['user_id'];

try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");
    
    // NOTLARI ÇEKME SORGUSU
    // Notlar tablosundaki ders_id ile Dersler tablosundaki id'yi birleştiriyoruz
    $sorgu = $pdo->prepare("
        SELECT d.ders_adi, n.sinav_adi, n.puan, n.tarih 
        FROM notlar n
        INNER JOIN dersler d ON n.ders_id = d.id
        WHERE n.ogrenci_id = ?
        ORDER BY n.tarih DESC
    ");
    $sorgu->execute([$user_id]);
    $notlar = $sorgu->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Hata oluştu: " . $e->getMessage());
}
?>

<div class="card">
    <h3>📊 Sınav Notlarım</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>Ders Adı</th>
                <th>Sınav Türü</th>
                <th>Not</th>
                <th>Tarih</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($notlar)): ?>
                <tr><td colspan="4" style="text-align:center;">Henüz girilmiş bir notunuz bulunmuyor.</td></tr>
            <?php else: ?>
                <?php foreach($notlar as $n): ?>
                <tr>
                    <td><?= htmlspecialchars($n['ders_adi']) ?></td>
                    <td><?= htmlspecialchars($n['sinav_adi']) ?></td>
                    <td><strong style="color:#e91e63;"><?= $n['puan'] ?></strong></td>
                    <td><?= date('d.m.Y', strtotime($n['tarih'])) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>