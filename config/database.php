<?php
// Konfigurasi Database
define('DB_HOST', 'localhost'); // Host database, biasanya 'localhost'
define('DB_USER', 'root');     // Username database
define('DB_PASS', '');         // Password database
define('DB_NAME', 'spk_karyawan'); // Nama database

// Membuat koneksi ke database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Mengecek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set karakter set ke utf8mb4 (opsional, untuk mendukung emoji dan karakter khusus)
$conn->set_charset("utf8mb4");

// Fungsi untuk menutup koneksi (bisa dipanggil di akhir setiap script atau ketika aplikasi ditutup)
function close_db_connection($conn) {
    $conn->close();
}
?>