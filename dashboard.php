<?php
session_start();

// Pengecekan Autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

require_once 'config/database.php';

// Ambil statistik
$total_karyawan = 0;
$total_kriteria = 0;
$karyawan_sudah_dinilai = 0;
$karyawan_belum_dinilai = 0;
$top_performers = [];

// Total Karyawan
$result = $conn->query("SELECT COUNT(*) as total FROM karyawan");
if ($row = $result->fetch_assoc()) {
    $total_karyawan = $row['total'];
}

// Total Kriteria
$result = $conn->query("SELECT COUNT(*) as total FROM kriteria");
if ($row = $result->fetch_assoc()) {
    $total_kriteria = $row['total'];
}

// Karyawan yang sudah dinilai (memiliki penilaian)
$result = $conn->query("SELECT COUNT(DISTINCT id_karyawan) as total FROM penilaian");
if ($row = $result->fetch_assoc()) {
    $karyawan_sudah_dinilai = $row['total'];
}
$karyawan_belum_dinilai = $total_karyawan - $karyawan_sudah_dinilai;

// Top 3 Performers (dari tabel hasil)
$result = $conn->query("SELECT h.peringkat, h.nilai_preferensi, k.nama_karyawan, k.jabatan 
                        FROM hasil h 
                        JOIN karyawan k ON h.id_karyawan = k.id_karyawan 
                        ORDER BY h.peringkat ASC 
                        LIMIT 3");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $top_performers[] = $row;
    }
}

close_db_connection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Penilaian Kinerja Karyawan</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8em;
        }
        
        .stat-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .stat-icon.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-icon.teal { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        
        .stat-info h3 {
            margin: 0;
            font-size: 2em;
            color: #333;
        }
        
        .stat-info p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 0.95em;
        }
        
        /* Section Title */
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .section-title h2 {
            margin: 0;
            color: #333;
            font-size: 1.3em;
        }
        
        /* Quick Actions Grid */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .action-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .action-card:hover {
            border-color: #1a73e8;
            box-shadow: 0 4px 15px rgba(26, 115, 232, 0.2);
            transform: translateY(-3px);
        }
        
        .action-card-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2em;
            margin: 0 auto 15px auto;
        }
        
        .action-card-icon.karyawan { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .action-card-icon.kriteria { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .action-card-icon.penilaian { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .action-card-icon.hasil { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        
        .action-card h3 {
            margin: 0 0 8px 0;
            color: #333;
            font-size: 1.1em;
        }
        
        .action-card p {
            margin: 0;
            color: #888;
            font-size: 0.85em;
        }
        
        /* Top Performers Section */
        .top-performers {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .performers-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .performer-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .performer-item:hover {
            background: #e8f0fe;
        }
        
        .performer-rank {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2em;
            color: white;
        }
        
        .performer-rank.gold { background: linear-gradient(135deg, #f5af19 0%, #f12711 100%); }
        .performer-rank.silver { background: linear-gradient(135deg, #bdc3c7 0%, #2c3e50 100%); }
        .performer-rank.bronze { background: linear-gradient(135deg, #b68d4c 0%, #d4a574 100%); }
        
        .performer-info {
            flex: 1;
        }
        
        .performer-info h4 {
            margin: 0;
            color: #333;
            font-size: 1.05em;
        }
        
        .performer-info p {
            margin: 3px 0 0 0;
            color: #888;
            font-size: 0.85em;
        }
        
        .performer-score {
            text-align: right;
        }
        
        .performer-score .score {
            font-size: 1.3em;
            font-weight: bold;
            color: #1a73e8;
        }
        
        .performer-score .label {
            font-size: 0.75em;
            color: #888;
        }
        
        .no-data-message {
            text-align: center;
            padding: 30px;
            color: #888;
        }
        
        .no-data-message .icon {
            font-size: 3em;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-content" style="max-width: 1200px; width: 100%; margin: 0 auto;">
        
        
        <!-- Statistics Cards -->
        <div class="section-title">
            <h2>📊 Ringkasan Data</h2>
        </div>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-info">
                    <h3><?php echo $total_karyawan; ?></h3>
                    <p>Total Karyawan</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">📋</div>
                <div class="stat-info">
                    <h3><?php echo $total_kriteria; ?></h3>
                    <p>Total Kriteria</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✅</div>
                <div class="stat-info">
                    <h3><?php echo $karyawan_sudah_dinilai; ?></h3>
                    <p>Sudah Dinilai</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon teal">⏳</div>
                <div class="stat-info">
                    <h3><?php echo $karyawan_belum_dinilai; ?></h3>
                    <p>Belum Dinilai</p>
                </div>
            </div>
        </div>
        
        
        <!-- Top Performers -->
        <div class="section-title">
            <h2>🏆 Karyawan Terbaik</h2>
        </div>
        <div class="top-performers">
            <?php if (count($top_performers) > 0): ?>
                <div class="performers-list">
                    <?php foreach ($top_performers as $index => $performer): 
                        $rankClass = '';
                        if ($performer['peringkat'] == 1) $rankClass = 'gold';
                        elseif ($performer['peringkat'] == 2) $rankClass = 'silver';
                        else $rankClass = 'bronze';
                    ?>
                        <div class="performer-item">
                            <div class="performer-rank <?php echo $rankClass; ?>">
                                <?php echo $performer['peringkat']; ?>
                            </div>
                            <div class="performer-info">
                                <h4><?php echo htmlspecialchars($performer['nama_karyawan']); ?></h4>
                                <p><?php echo htmlspecialchars($performer['jabatan']); ?></p>
                            </div>
                            <div class="performer-score">
                                <div class="score"><?php echo number_format($performer['nilai_preferensi'], 4); ?></div>
                                <div class="label">Nilai Preferensi</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-data-message">
                    <div class="icon">🔍</div>
                    <p>Belum ada hasil penilaian. Silakan lakukan penilaian terlebih dahulu.</p>
                    <a href="penilaian.php" style="color: #1a73e8; font-weight: bold;">→ Mulai Penilaian</a>
                </div>
            <?php endif; ?>
        </div>
        
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>