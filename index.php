<?php
session_start(); // Mulai sesi untuk menyimpan status login
require_once 'config/database.php'; // Sertakan file koneksi database

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $conn->real_escape_string($_POST['password']);

    // Query untuk mencari user di database
    // CATATAN: Dalam aplikasi nyata, password harus di-hash (misal menggunakan password_hash())
    // dan diverifikasi dengan password_verify()
    $sql = "SELECT * FROM users WHERE nama_pengguna = '$username'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Contoh sederhana: verifikasi password tanpa hashing (TIDAK AMAN UNTUK PRODUKSI)
        if ($password === $user['kata_sandi']) {
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['username'] = $user['nama_pengguna'];
            $_SESSION['role'] = $user['peran']; // Simpan peran jika ada
            header('Location: dashboard.php'); // Redirect ke halaman dashboard
            exit();
        } else {
            $error_message = "Password salah.";
        }
    } else {
        $error_message = "Username tidak ditemukan.";
    }
}

close_db_connection($conn); // Tutup koneksi setelah digunakan
?>

<!DOCTYPE html>
<html lang="en">
    <style> .judul{
        display: flexbox;
        justify-content: center;
        align-items: center;
        }
    </style>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Penilaian Kinerja Karyawan</title>
    <link rel="stylesheet" href="assets/css/style.css"> <!-- Link ke CSS kita -->
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <img src="assets/img/spk_logo.png" alt="SPK Logo">
            <h1 class="judul">SISTEM PENILAIAN KINERJA KARYAWAN</h1>
        </div>
        <div class="login-card">
            <h2>LOGIN</h2>
            <?php if ($error_message): ?>
                <p class="error-message"><?php echo $error_message; ?></p>
            <?php endif; ?>
            <form method="POST" action="index.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Masukkan username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn-primary">MASUK</button>
            </form>
        </div>
    </div>
</body>
</html>