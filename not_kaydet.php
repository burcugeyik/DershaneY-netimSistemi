<?php
session_start();
$pdo = new PDO("mysql:host=127.0.0.1;dbname=dershane;charset=utf8mb4", "root", "");

if ($_POST) {
    $ders_id = $_POST['ders_id'];
    $sinav_adi = $_POST['sinav_adi'];
    $notlar = $_POST['notlar'];

    foreach ($notlar as $ogrenci_id => $puan) {
        $sorgu = $pdo->prepare("INSERT INTO sinav_sonuclari (ogrenci_id, ders_id, sinav_adi, puan) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE puan = VALUES(puan)");
        $sorgu->execute([$ogrenci_id, $ders_id, $sinav_adi, $puan]);
    }
    header("Location: not_giris.php?durum=ok");
}