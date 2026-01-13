<?php
session_start();
require_once 'config/database.php';
require_once 'functions/spk_logic.php';

// Pengecekan Autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$spk_results_topsis = [];
$spk_results_saw = [];
$calculation_message = '';
$detail_calculations = [];
$all_employees_rated = false;

// Ambil semua data yang dibutuhkan untuk perhitungan
$spk_data = get_spk_data($conn);

// Cek apakah semua karyawan sudah dinilai
$total_karyawan = count($spk_data['karyawan']);
$karyawan_dengan_penilaian = 0;
$karyawan_belum_dinilai = [];

foreach ($spk_data['karyawan'] as $kid => $kar) {
    $ada_penilaian = false;
    foreach ($spk_data['kriteria'] as $krid => $krit) {
        if (isset($spk_data['penilaian'][$kid][$krid])) {
            $ada_penilaian = true;
            break;
        }
    }
    if ($ada_penilaian) {
        $karyawan_dengan_penilaian++;
    } else {
        $karyawan_belum_dinilai[] = $kar['nama_karyawan'];
    }
}

$all_employees_rated = ($total_karyawan > 0 && $karyawan_dengan_penilaian == $total_karyawan);

// Pastikan ada data untuk perhitungan
if (empty($spk_data['karyawan']) || empty($spk_data['kriteria'])) {
    $calculation_message = '<div class="alert error">Tidak ada data karyawan atau kriteria yang cukup untuk melakukan perhitungan SPK.</div>';
} elseif (!$all_employees_rated) {
    $calculation_message = '<div class="alert error">
        <strong>⚠️ Perhitungan belum bisa dilakukan!</strong><br><br>
        Semua karyawan harus dinilai terlebih dahulu.<br>
        Status: <strong>' . $karyawan_dengan_penilaian . '/' . $total_karyawan . '</strong> karyawan sudah dinilai.<br><br>
        Karyawan yang belum dinilai: <strong>' . implode(', ', $karyawan_belum_dinilai) . '</strong><br><br>
        <a href="penilaian.php" style="color: #155724; font-weight: bold;">→ Klik di sini untuk ke halaman Penilaian</a>
    </div>';
} else {
    // Lakukan perhitungan SAW terlebih dahulu
    $saw_output = calculate_saw_normalization($spk_data);
    $spk_results_saw = $saw_output['results'];
    
    // Simpan detail untuk ditampilkan
    $detail_calculations['normalisasi_saw'] = $saw_output['normalisasi'];
    $detail_calculations['matriks_terbobot'] = $saw_output['matriks_terbobot'];
    
    // Lakukan perhitungan TOPSIS menggunakan hasil SAW
    $topsis_output = calculate_spk($spk_data);
    
    if ($topsis_output['status'] == 'success') {
        $spk_results_topsis = $topsis_output['results'];
        $detail_calculations['ideal_positif'] = $topsis_output['ideal_positif'];
        $detail_calculations['ideal_negatif'] = $topsis_output['ideal_negatif'];

        // Simpan atau update hasil ke tabel 'hasil'
        $conn->query("TRUNCATE TABLE hasil");

        foreach ($spk_results_topsis as $result) {
            $id_karyawan = $conn->real_escape_string($result['id_karyawan']);
            $nilai_preferensi = $conn->real_escape_string($result['nilai_preferensi']);
            $peringkat = $conn->real_escape_string($result['peringkat']);

            $sql_insert_hasil = "INSERT INTO hasil (id_karyawan, nilai_preferensi, peringkat) VALUES ($id_karyawan, $nilai_preferensi, $peringkat)";
            if ($conn->query($sql_insert_hasil) !== TRUE) {
                error_log("Gagal menyimpan hasil untuk karyawan ID $id_karyawan: " . $conn->error);
            }
        }
        $calculation_message = '<div class="alert success">Perhitungan SPK (Hybrid SAW-TOPSIS) berhasil dilakukan dan hasilnya disimpan.</div>';

    } else {
        $calculation_message = '<div class="alert error">' . htmlspecialchars($topsis_output['message']) . '</div>';
    }
}

close_db_connection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Penilaian - Sistem Penilaian Kinerja Karyawan</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        .step-section {
            margin-bottom: 30px;
            padding: 20px;
            background-color: #f9f9f9;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .step-section h4 {
            color: #2c3e50;
            margin-top: 0;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .step-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background-color: #3498db;
            color: white;
            border-radius: 50%;
            font-weight: bold;
            font-size: 0.9em;
        }
        
        .formula {
            background-color: #ecf0f1;
            padding: 10px 15px;
            border-left: 4px solid #3498db;
            margin: 10px 0;
            font-family: 'Courier New', monospace;
            font-size: 0.95em;
        }
        
        .result-section {
            margin-top: 40px;
            padding: 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            color: #2c3e50;
        }
        
        .result-section h3 {
            color: white;
            margin-top: 0;
            margin-bottom: 20px;
        }
        
        .result-section .data-table {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .result-section .data-table th {
            background-color: #2c3e50;
            color: white;
        }
        
        .bobot-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 10px 0;
        }
        
        .bobot-item {
            background-color: #e8f0fe;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.9em;
        }
        
        .bobot-item strong {
            color: #1a73e8;
        }
        
        .interpretation-box {
            background-color: #e8f5e9;
            border: 1px solid #c8e6c9;
            padding: 15px 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .interpretation-box h5 {
            margin-top: 0;
            color: #2e7d32;
        }
        
        .interpretation-box ul {
            margin-bottom: 0;
        }
        
        .section-divider {
            border: none;
            border-top: 2px dashed #ddd;
            margin: 30px 0;
        }
        
        .method-intro {
            background-color: #e3f2fd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .method-intro h3 {
            margin-top: 0;
            color: #1565c0;
        }
        
        .method-intro p {
            margin-bottom: 0;
            color: #1976d2;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-content">
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h2 >HASIL PENILAIAN KINERJA KARYAWAN</h2>
                <button class="btn-primary" onclick="generatePdf()">CETAK LAPORAN</button>
            </div> 
            <div class="card-body">
                <?php echo $calculation_message; ?>

                <?php if (!empty($spk_results_topsis)): ?>
                    
                    <div id="report-content">
                        
                        <!-- Pengenalan Metode -->
                        <div class="method-intro">
                            <h3>📊 Metode Hybrid SAW-TOPSIS</h3>
                            <p>Perhitungan menggunakan metode gabungan: <strong>Normalisasi & Pembobotan dengan SAW</strong>, kemudian <strong>Perangkingan dengan TOPSIS</strong>.</p>
                        </div>

                        <!-- Matriks Keputusan Awal -->
                        <div class="step-section">
                            <h4><span class="step-number">1</span> Matriks Keputusan Awal</h4>
                            <p>Data penilaian awal setiap karyawan untuk masing-masing kriteria:</p>
                            
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Karyawan \ Kriteria</th>
                                        <?php $kriteria_index = 1; foreach ($spk_data['kriteria'] as $krit): ?>
                                            <th>C<?php echo $kriteria_index; ?><br><small>(<?php echo htmlspecialchars($krit['nama_kriteria']); ?>)</small></th>
                                        <?php $kriteria_index++; endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($spk_data['karyawan'] as $kid => $kar): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($kar['nama_karyawan']); ?></td>
                                            <?php foreach (array_keys($spk_data['kriteria']) as $krid): ?>
                                                <td><?php echo isset($spk_data['penilaian'][$kid][$krid]) ? htmlspecialchars($spk_data['penilaian'][$kid][$krid]) : '-'; ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <p style="margin-top: 15px;"><strong>Keterangan Kriteria:</strong></p>
                            <div class="bobot-list">
                                <?php $kriteria_index = 1; foreach ($spk_data['kriteria'] as $krit): ?>
                                    <span class="bobot-item">
                                        C<?php echo $kriteria_index; ?> = <?php echo htmlspecialchars($krit['nama_kriteria']); ?> (<?php echo htmlspecialchars($krit['tipe']); ?>, W=<?php echo htmlspecialchars($krit['bobot']); ?>)
                                    </span>
                                <?php $kriteria_index++; endforeach; ?>
                            </div>
                        </div>

                        <!-- Langkah 2: Normalisasi Matriks -->
                        <div class="step-section">
                            <h4><span class="step-number">2</span> Normalisasi Matriks (R)</h4>
                            <p class="formula">Rij = Xij / Max(Xij) untuk kriteria Benefit</p>
                            <p class="formula">Rij = Min(Xij) / Xij untuk kriteria Cost</p>
                            
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Karyawan</th>
                                        <?php foreach ($spk_data['kriteria'] as $krit): ?>
                                            <th><?php echo htmlspecialchars($krit['nama_kriteria']); ?><br>
                                                <small>(<?php echo htmlspecialchars($krit['tipe']); ?>)</small>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($spk_data['karyawan'] as $kid => $kar): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($kar['nama_karyawan']); ?></td>
                                            <?php foreach (array_keys($spk_data['kriteria']) as $krid): ?>
                                                <td><?php echo number_format($detail_calculations['normalisasi_saw'][$kid][$krid], 4); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Langkah 3: Matriks Terbobot -->
                        <div class="step-section">
                            <h4><span class="step-number">3</span> Matriks Terbobot (V = R × W)</h4>
                            <p><strong>Bobot Kriteria (W):</strong></p>
                            <div class="bobot-list">
                                <?php foreach ($spk_data['kriteria'] as $krit): ?>
                                    <span class="bobot-item">
                                        <?php echo htmlspecialchars($krit['nama_kriteria']); ?>: <strong><?php echo htmlspecialchars($krit['bobot']); ?></strong>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                            
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Karyawan</th>
                                        <?php foreach ($spk_data['kriteria'] as $krit): ?>
                                            <th><?php echo htmlspecialchars($krit['nama_kriteria']); ?></th>
                                        <?php endforeach; ?>
                                        <th>Total Skor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($spk_data['karyawan'] as $kid => $kar): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($kar['nama_karyawan']); ?></td>
                                            <?php 
                                            $total = 0;
                                            foreach (array_keys($spk_data['kriteria']) as $krid): 
                                                $val = $detail_calculations['matriks_terbobot'][$kid][$krid];
                                                $total += $val;
                                            ?>
                                                <td><?php echo number_format($val, 4); ?></td>
                                            <?php endforeach; ?>
                                            <td><strong><?php echo number_format($total, 4); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <hr class="section-divider">

                        <!-- Langkah 4: Solusi Ideal -->
                        <div class="step-section">
                            <h4><span class="step-number">4</span> Solusi Ideal Positif (A+) dan Negatif (A-)</h4>
                            <p><strong>A+ (Benefit = Max, Cost = Min):</strong></p>
                            <table class="data-table">
                                <tr>
                                    <?php foreach ($spk_data['kriteria'] as $krid => $krit): ?>
                                        <th><?php echo htmlspecialchars($krit['nama_kriteria']); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <?php foreach (array_keys($spk_data['kriteria']) as $krid): ?>
                                        <td><?php echo number_format($detail_calculations['ideal_positif'][$krid], 4); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            </table>
                            
                            <p style="margin-top: 15px;"><strong>A- (Benefit = Min, Cost = Max):</strong></p>
                            <table class="data-table">
                                <tr>
                                    <?php foreach ($spk_data['kriteria'] as $krid => $krit): ?>
                                        <th><?php echo htmlspecialchars($krit['nama_kriteria']); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <?php foreach (array_keys($spk_data['kriteria']) as $krid): ?>
                                        <td><?php echo number_format($detail_calculations['ideal_negatif'][$krid], 4); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            </table>
                        </div>

                        <!-- Langkah 5: Perhitungan Jarak -->
                        <div class="step-section">
                            <h4><span class="step-number">5</span> Perhitungan Jarak ke Solusi Ideal</h4>
                            <p class="formula">D+ = √Σ(Vij - A+j)² &nbsp;&nbsp;(Jarak ke Ideal Positif)</p>
                            <p class="formula">D- = √Σ(Vij - A-j)² &nbsp;&nbsp;(Jarak ke Ideal Negatif)</p>
                            
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Karyawan</th>
                                        <th>D+ (Jarak ke Ideal Positif)</th>
                                        <th>D- (Jarak ke Ideal Negatif)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($spk_results_topsis as $result): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($result['nama_karyawan']); ?></td>
                                            <td><?php echo htmlspecialchars($result['d_plus']); ?></td>
                                            <td><?php echo htmlspecialchars($result['d_minus']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Langkah 6: Nilai Preferensi -->
                        <div class="step-section">
                            <h4><span class="step-number">6</span> Perhitungan Nilai Preferensi (Ci)</h4>
                            <p class="formula">Ci = D- / (D+ + D-)</p>
                            <p>Nilai Ci berkisar antara 0-1. Semakin mendekati 1, semakin baik alternatifnya.</p>
                            
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Karyawan</th>
                                        <th>D+</th>
                                        <th>D-</th>
                                        <th>Nilai Preferensi (Ci)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($spk_results_topsis as $result): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($result['nama_karyawan']); ?></td>
                                            <td><?php echo htmlspecialchars($result['d_plus']); ?></td>
                                            <td><?php echo htmlspecialchars($result['d_minus']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($result['nilai_preferensi']); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <hr class="section-divider">

                        <!-- Hasil Akhir -->
                        <div class="result-section">
                            <h3>🏆 HASIL PERANGKINGAN AKHIR</h3>
                            
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Peringkat</th>
                                        <th>Nama Karyawan</th>
                                        <th>Nilai Preferensi (Ci)</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($spk_results_topsis as $result): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($result['peringkat']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($result['nama_karyawan']); ?></td>
                                            <td><strong><?php echo htmlspecialchars($result['nilai_preferensi']); ?></strong></td>
                                            <td>
                                                <?php if ($result['peringkat'] == 1): ?>
                                                    <span style="color: #ffdd1cff; font-weight: bold;">TERBAIK ★</span>
                                                <?php elseif ($result['peringkat'] == 2): ?>
                                                    <span style="color: #81c5fdff; font-weight: bold;">Sangat Baik</span>
                                                <?php else: ?>
                                                    <span style="color: #9b9b9bff; font-weight: bold;">Baik</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Interpretasi Hasil -->
                        <div class="interpretation-box">
                            <h5>📝 Interpretasi Hasil</h5>
                            <ul>
                                <li><strong>Nilai Preferensi (Ci)</strong>: Semakin mendekati 1, semakin baik performanya</li>
                                <li><strong>D+</strong>: Jarak ke solusi ideal positif (semakin kecil semakin baik)</li>
                                <li><strong>D-</strong>: Jarak ke solusi ideal negatif (semakin besar semakin baik)</li>
                            </ul>
                        </div>
                        
                    </div>
                    
                <?php else: ?>
                    <p>Silakan input data karyawan, kriteria, dan penilaian terlebih dahulu untuk melihat hasil.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <script>
        const { jsPDF } = window.jspdf;

        function generatePdf() {
            const pdf = new jsPDF('p', 'mm', 'A4');
            const pageWidth = pdf.internal.pageSize.getWidth();
            const pageHeight = pdf.internal.pageSize.getHeight();
            const margin = 20;
            let yPos = margin;

            // === HEADER ===
            pdf.setFillColor(13, 71, 161); // Dark blue
            pdf.rect(0, 0, pageWidth, 35, 'F');
            
            pdf.setTextColor(255, 255, 255);
            pdf.setFontSize(18);
            pdf.setFont('helvetica', 'bold');
            pdf.text('LAPORAN HASIL PENILAIAN KINERJA KARYAWAN', pageWidth / 2, 15, { align: 'center' });
            
            pdf.setFontSize(11);
            pdf.setFont('helvetica', 'normal');
            pdf.text('Sistem Penilaian Kinerja Karyawan - Metode Hybrid SAW-TOPSIS', pageWidth / 2, 25, { align: 'center' });
            
            yPos = 50;

            // === INFO SECTION ===
            pdf.setTextColor(0, 0, 0);
            pdf.setFontSize(10);
            
            const today = new Date();
            const dateStr = today.toLocaleDateString('id-ID', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            const timeStr = today.toLocaleTimeString('id-ID', { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            
            pdf.setFont('helvetica', 'bold');
            pdf.text('Tanggal Cetak:', margin, yPos);
            pdf.setFont('helvetica', 'normal');
            pdf.text(dateStr + ', ' + timeStr, margin + 35, yPos);
            
            yPos += 7;
            pdf.setFont('helvetica', 'bold');
            pdf.text('Metode:', margin, yPos);
            pdf.setFont('helvetica', 'normal');
            pdf.text('Hybrid SAW-TOPSIS (Simple Additive Weighting - TOPSIS)', margin + 35, yPos);
            
            yPos += 15;

            // === TITLE ===
            pdf.setFillColor(240, 240, 240);
            pdf.rect(margin, yPos - 5, pageWidth - (margin * 2), 12, 'F');
            pdf.setFontSize(12);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(13, 71, 161);
            pdf.text('HASIL PERANGKINGAN AKHIR', pageWidth / 2, yPos + 3, { align: 'center' });
            
            yPos += 15;

            // === TABLE DATA ===
            const tableData = [
                <?php foreach ($spk_results_topsis as $result): ?>
                [
                    '<?php echo $result['peringkat']; ?>',
                    '<?php echo addslashes($result['nama_karyawan']); ?>',
                    '<?php echo $result['nilai_preferensi']; ?>',
                    '<?php 
                        if ($result['peringkat'] == 1) echo "Terbaik";
                        elseif ($result['peringkat'] == 2) echo "Sangat Baik";
                        else echo "Baik";
                    ?>'
                ],
                <?php endforeach; ?>
            ];

            pdf.autoTable({
                startY: yPos,
                head: [['Peringkat', 'Nama Karyawan', 'Nilai Preferensi', 'Status']],
                body: tableData,
                theme: 'grid',
                headStyles: {
                    fillColor: [13, 71, 161],
                    textColor: [255, 255, 255],
                    fontStyle: 'bold',
                    halign: 'center',
                    fontSize: 10
                },
                bodyStyles: {
                    fontSize: 10,
                    valign: 'middle'
                },
                columnStyles: {
                    0: { halign: 'center', cellWidth: 25 },
                    1: { halign: 'left', cellWidth: 60 },
                    2: { halign: 'center', cellWidth: 40 },
                    3: { halign: 'center', cellWidth: 35 }
                },
                alternateRowStyles: {
                    fillColor: [248, 249, 250]
                },
                margin: { left: margin, right: margin },
                tableWidth: 'auto'
            });

            yPos = pdf.lastAutoTable.finalY + 15;

            // === KETERANGAN ===
            pdf.setFontSize(9);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(0, 0, 0);
            pdf.text('Keterangan:', margin, yPos);
            
            yPos += 5;
            pdf.setFont('helvetica', 'normal');
            pdf.setFontSize(8);
            pdf.text('• Nilai Preferensi (Ci) dihitung menggunakan metode TOPSIS dengan rentang 0 - 1', margin, yPos);
            yPos += 4;
            pdf.text('• Semakin tinggi nilai preferensi, semakin baik kinerja karyawan', margin, yPos);
            yPos += 4;
            pdf.text('• Normalisasi dan pembobotan menggunakan metode SAW (Simple Additive Weighting)', margin, yPos);

            // === FOOTER ===
            pdf.setFillColor(51, 51, 51);
            pdf.rect(0, pageHeight - 15, pageWidth, 15, 'F');
            
            pdf.setTextColor(255, 255, 255);
            pdf.setFontSize(8);
            pdf.text('© ' + today.getFullYear() + ' Sistem Penilaian Kinerja Karyawan - Dokumen ini dibuat secara otomatis', pageWidth / 2, pageHeight - 6, { align: 'center' });

            // === SAVE ===
            const fileName = 'Laporan_Penilaian_Karyawan_' + today.getFullYear() + 
                            ('0' + (today.getMonth() + 1)).slice(-2) + 
                            ('0' + today.getDate()).slice(-2) + '.pdf';
            pdf.save(fileName);
        }
    </script>
</body>
</html>