<?php
session_start();
require_once 'config/database.php';

// Pengecekan Autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$selected_karyawan_id = null;
$karyawan_detail = null;
$kriteria_list = [];
$penilaian_data = [];

// --- Logika Pilih Karyawan ---
if (isset($_GET['karyawan_id'])) {
    $selected_karyawan_id = $conn->real_escape_string($_GET['karyawan_id']);

    // Ambil detail karyawan yang dipilih
    $sql_karyawan = "SELECT id_karyawan, nama_karyawan, jabatan FROM karyawan WHERE id_karyawan = $selected_karyawan_id";
    $result_karyawan = $conn->query($sql_karyawan);
    if ($result_karyawan->num_rows > 0) {
        $karyawan_detail = $result_karyawan->fetch_assoc();
    } else {
        $message = '<div class="alert error">Karyawan tidak ditemukan.</div>';
        $selected_karyawan_id = null; // Reset selection
    }

    if ($karyawan_detail) {
        // Ambil daftar semua kriteria
        $sql_kriteria = "SELECT id_kriteria, nama_kriteria, bobot, tipe FROM kriteria ORDER BY id_kriteria ASC";
        $result_kriteria = $conn->query($sql_kriteria);
        if ($result_kriteria->num_rows > 0) {
            while ($row = $result_kriteria->fetch_assoc()) {
                $kriteria_list[] = $row;
            }
        }

        // Ambil nilai penilaian yang sudah ada untuk karyawan ini
        $sql_penilaian = "SELECT id_kriteria, nilai FROM penilaian WHERE id_karyawan = $selected_karyawan_id";
        $result_penilaian = $conn->query($sql_penilaian);
        if ($result_penilaian->num_rows > 0) {
            while ($row = $result_penilaian->fetch_assoc()) {
                $penilaian_data[$row['id_kriteria']] = $row['nilai'];
            }
        }
    }
}

// --- Logika Simpan/Update Penilaian ---
if (isset($_POST['save_penilaian'])) {
    $karyawan_id_for_save = $conn->real_escape_string($_POST['id_karyawan']);
    $penilaian_input = $_POST['nilai_kriteria']; // Array dari input nilai

    // Hapus penilaian lama untuk karyawan ini untuk kemudian disisipkan yang baru
    $conn->query("DELETE FROM penilaian WHERE id_karyawan = $karyawan_id_for_save");

    $insert_success = true;
    foreach ($penilaian_input as $kriteria_id => $nilai) {
        $kriteria_id = $conn->real_escape_string($kriteria_id);
        $nilai = $conn->real_escape_string($nilai);

        $sql_insert = "INSERT INTO penilaian (id_karyawan, id_kriteria, nilai) VALUES ($karyawan_id_for_save, $kriteria_id, $nilai)";
        if ($conn->query($sql_insert) !== TRUE) {
            $insert_success = false;
            break;
        }
    }

    if ($insert_success) {
        $message = '<div class="alert success">Penilaian karyawan berhasil disimpan.</div>';
    } else {
        $message = '<div class="alert error">Error menyimpan penilaian: ' . $conn->error . '</div>';
    }

    // Redirect kembali ke halaman ini dengan karyawan yang sama terpilih
    header("Location: penilaian.php?karyawan_id=$karyawan_id_for_save");
    exit();
}

// Ambil semua daftar karyawan untuk pilihan
$all_karyawan = [];
$sql_all_karyawan = "SELECT k.id_karyawan, k.nama_karyawan, k.jabatan,
                     (SELECT COUNT(*) FROM penilaian p WHERE p.id_karyawan = k.id_karyawan) as jumlah_penilaian
                     FROM karyawan k ORDER BY k.nama_karyawan ASC";
$result_all_karyawan = $conn->query($sql_all_karyawan);
if ($result_all_karyawan->num_rows > 0) {
    while ($row = $result_all_karyawan->fetch_assoc()) {
        $all_karyawan[] = $row;
    }
}

// Hitung total kriteria untuk status
$total_kriteria = count($kriteria_list);

// Cek apakah semua karyawan sudah dinilai
$total_karyawan = count($all_karyawan);
$karyawan_sudah_dinilai = 0;
foreach ($all_karyawan as $k) {
    if ($k['jumlah_penilaian'] > 0) {
        $karyawan_sudah_dinilai++;
    }
}
$semua_sudah_dinilai = ($total_karyawan > 0 && $karyawan_sudah_dinilai == $total_karyawan);

close_db_connection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian Karyawan - Sistem Penilaian Kinerja Karyawan</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Penilaian Page Styles */
        .karyawan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .karyawan-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .karyawan-card:hover {
            border-color: #1a73e8;
            box-shadow: 0 4px 12px rgba(26, 115, 232, 0.15);
            transform: translateY(-2px);
        }
        
        .karyawan-card.selected {
            border-color: #1a73e8;
            background: linear-gradient(135deg, #e8f0fe 0%, #f5f9ff 100%);
            box-shadow: 0 4px 12px rgba(26, 115, 232, 0.2);
        }
        
        .karyawan-card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 12px;
        }
        
        .karyawan-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .karyawan-card-info h4 {
            margin: 0;
            color: #333;
            font-size: 1.1em;
        }
        
        .karyawan-card-info p {
            margin: 4px 0 0 0;
            color: #666;
            font-size: 0.9em;
        }
        
        .karyawan-card-status {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #eee;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .status-complete {
            background-color: #e6f4ea;
            color: #1e8e3e;
        }
        
        .status-incomplete {
            background-color: #fef7e0;
            color: #f9a825;
        }
        
        .status-empty {
            background-color: #fce8e6;
            color: #d93025;
        }
        
        /* Penilaian Form Section */
        .penilaian-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin-top: 20px;
        }
        
        .penilaian-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .penilaian-header-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .penilaian-header-info .karyawan-avatar {
            width: 60px;
            height: 60px;
            font-size: 1.4em;
        }
        
        .penilaian-header-text h3 {
            margin: 0;
            color: #1a73e8;
            font-size: 1.3em;
        }
        
        .penilaian-header-text p {
            margin: 5px 0 0 0;
            color: #666;
        }
        
        .penilaian-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .penilaian-table th {
            color: #333;
            padding: 14px 16px;
            text-align: left;
            font-weight: 600;
        }
        
        .penilaian-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #eee;
        }
        
        .penilaian-table tr:last-child td {
            border-bottom: none;
        }
        
        .penilaian-table tr:hover {
            background-color: #f5f9ff;
        }
        
        .kriteria-name {
            font-weight: 500;
            color: #333;
        }
        
        .kriteria-detail {
            font-size: 0.85em;
            color: #888;
            margin-top: 3px;
        }
        
        .nilai-input {
            width: 100px;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            text-align: center;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        
        .nilai-input:focus {
            border-color: #1a73e8;
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.15);
        }
        
        .nilai-input:valid {
            border-color: #1e8e3e;
        }
        
        .penilaian-actions {
            display: flex;
            gap: 15px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
        }
        
        .btn-save {
            background: linear-gradient(135deg, #1e8e3e 0%, #137333 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(30, 142, 62, 0.3);
        }
        
        .btn-hasil {
            background: #0d47a1;
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-hasil:hover:not(.disabled) {
            background-color: #0b3a8a;
        }
        
        .btn-hasil.disabled {
            background: #ccc;
            cursor: not-allowed;
            opacity: 0.7;
        }
        
        .hasil-status {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .status-info {
            font-size: 0.9em;
            color: #666;
        }
        
        .status-info.complete {
            color: #1e8e3e;
        }
        
        .status-info.incomplete {
            color: #d93025;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state-icon {
            font-size: 3em;
            margin-bottom: 15px;
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .section-title h3 {
            margin: 0;
            color: #333;
        }
        
        .section-title .count-badge {
            background: #1a73e8;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
        }
        
        .no-kriteria-warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 15px 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-content">
        <div class="card">
            <div class="card-header">
                <h2>PENILAIAN KARYAWAN</h2>
                <div class="hasil-status">
                    <span class="status-info <?php echo $semua_sudah_dinilai ? 'complete' : 'incomplete'; ?>">
                        <?php echo $karyawan_sudah_dinilai; ?>/<?php echo $total_karyawan; ?> karyawan sudah dinilai
                    </span>
                    <?php if ($semua_sudah_dinilai): ?>
                        <a href="hasil.php" class="btn-hasil">
                            📊 LIHAT HASIL PERHITUNGAN
                        </a>
                    <?php else: ?>
                        <span class="btn-hasil disabled" title="Semua karyawan harus dinilai terlebih dahulu">
                            📊 LIHAT HASIL PERHITUNGAN
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <?php echo $message; ?>

                <!-- Daftar Karyawan -->
                <div class="section-title">
                    <h3>📋 Pilih Karyawan untuk Dinilai</h3>
                    <span class="count-badge"><?php echo count($all_karyawan); ?> Karyawan</span>
                </div>
                
                <?php if (count($all_karyawan) > 0): ?>
                    <div class="karyawan-grid">
                        <?php foreach ($all_karyawan as $karyawan): 
                            $is_selected = ($selected_karyawan_id == $karyawan['id_karyawan']);
                            $initials = strtoupper(substr($karyawan['nama_karyawan'], 0, 1));
                            $has_penilaian = $karyawan['jumlah_penilaian'] > 0;
                        ?>
                            <div class="karyawan-card <?php echo $is_selected ? 'selected' : ''; ?>" 
                                 onclick="window.location.href='penilaian.php?karyawan_id=<?php echo $karyawan['id_karyawan']; ?>'">
                                <div class="karyawan-card-header">
                                    <div class="karyawan-avatar"><?php echo $initials; ?></div>
                                    <div class="karyawan-card-info">
                                        <h4><?php echo htmlspecialchars($karyawan['nama_karyawan']); ?></h4>
                                        <p><?php echo htmlspecialchars($karyawan['jabatan']); ?></p>
                                    </div>
                                </div>
                                <div class="karyawan-card-status">
                                    <?php if ($has_penilaian): ?>
                                        <span class="status-badge status-complete">✅ Sudah Dinilai</span>
                                    <?php else: ?>
                                        <span class="status-badge status-empty">⚠️ Belum Dinilai</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👥</div>
                        <p>Belum ada data karyawan. Silakan tambahkan karyawan terlebih dahulu.</p>
                        <a href="karyawan.php" class="btn-primary" style="margin-top: 15px; display: inline-block;">+ Tambah Karyawan</a>
                    </div>
                <?php endif; ?>

                <!-- Form Penilaian (jika karyawan dipilih) -->
                <?php if ($karyawan_detail): ?>
                    <div class="penilaian-section">
                        <div class="penilaian-header">
                            <div class="penilaian-header-info">
                                <div class="karyawan-avatar"><?php echo strtoupper(substr($karyawan_detail['nama_karyawan'], 0, 1)); ?></div>
                                <div class="penilaian-header-text">
                                    <h3><?php echo htmlspecialchars($karyawan_detail['nama_karyawan']); ?></h3>
                                    <p>Jabatan: <?php echo htmlspecialchars($karyawan_detail['jabatan']); ?></p>
                                </div>
                            </div>
                        </div>

                        <?php if (count($kriteria_list) > 0): ?>
                            <form method="POST" action="penilaian.php">
                                <input type="hidden" name="id_karyawan" value="<?php echo htmlspecialchars($karyawan_detail['id_karyawan']); ?>">
                                
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 60px;">NO</th>
                                            <th>KRITERIA</th>
                                            <th style="width: 100px;">BOBOT</th>
                                            <th style="width: 150px;">NILAI (0-100)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($kriteria_list as $kriteria): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td>
                                                    <div class="kriteria-name"><?php echo htmlspecialchars($kriteria['nama_kriteria']); ?></div>
                                                    <div class="kriteria-detail">Tipe: <?php echo htmlspecialchars($kriteria['tipe']); ?></div>
                                                </td>
                                                <td><?php echo htmlspecialchars($kriteria['bobot']); ?></td>
                                                <td>
                                                    <input type="number"
                                                           class="nilai-input"
                                                           name="nilai_kriteria[<?php echo $kriteria['id_kriteria']; ?>]"
                                                           min="0" max="100" step="1"
                                                           value="<?php echo isset($penilaian_data[$kriteria['id_kriteria']]) ? htmlspecialchars($penilaian_data[$kriteria['id_kriteria']]) : ''; ?>"
                                                           placeholder="0-100"
                                                           required>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <div class="penilaian-actions">
                                    <button type="submit" name="save_penilaian" class="btn-save">
                                        💾 SIMPAN PENILAIAN
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="no-kriteria-warning">
                                ⚠️ Tidak ada kriteria yang tersedia. <a href="kriteria.php">Tambahkan kriteria</a> terlebih dahulu untuk melakukan penilaian.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>