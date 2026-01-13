<?php
// Pastikan session sudah dimulai di halaman yang memanggil header ini
// session_start();
?>
<header class="app-header">
    <div class="header-left">
        <div class="logo">
            <img src="assets/img/spk_logo.png" alt="SPK Logo">
            <h2>SISTEM PENILAIAN KINERJA KARYAWAN</h2>
        </div>
    </div>
    <div class="header-right">
        <div class="user-dropdown">
            <span class="user-info">
                <img src="assets/img/user_avatar.png" alt="User Avatar" class="user-avatar">
                <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Guest'; ?>
            </span>
            <div class="dropdown-content">
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</header>
<nav class="main-nav">
    <ul style="display: flex; gap: 10px;">
        <li><a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="karyawan.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'karyawan.php') ? 'active' : ''; ?>">Karyawan</a></li>
        <li><a href="kriteria.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'kriteria.php') ? 'active' : ''; ?>">Kriteria</a></li>
        <li><a href="penilaian.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'penilaian.php') ? 'active' : ''; ?>">Penilaian</a></li>
        <li><a href="hasil.php" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'hasil.php') ? 'active' : ''; ?>">Hasil</a></li>
    </ul>
</nav>
<div class="page-wrapper">