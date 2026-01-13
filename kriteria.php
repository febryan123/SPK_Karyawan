<?php
session_start();
require_once 'config/database.php';

// Pengecekan Autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';

// --- Logika Simpan Semua Kriteria (dari JSON) ---
if (isset($_POST['save_kriteria_json'])) {
    $kriteria_json = $_POST['kriteria_data'] ?? '[]';
    $kriteria_list = json_decode($kriteria_json, true);
    
    if (empty($kriteria_list)) {
        $message = '<div class="alert error">Error: Data kriteria kosong.</div>';
    } else {
        // Validasi total bobot harus = 1
        $total_bobot = 0;
        foreach ($kriteria_list as $krit) {
            $total_bobot += (float)$krit['bobot'];
        }
        
        // Toleransi floating point
        if (abs($total_bobot - 1.0) > 0.001) {
            $message = '<div class="alert error">Error: Total bobot harus = 1.00. Total saat ini: ' . number_format($total_bobot, 2) . '</div>';
        } else {
            // Hapus semua data terkait karena kriteria berubah
            $conn->query("DELETE FROM hasil");     // Hapus hasil perhitungan
            $conn->query("DELETE FROM penilaian"); // Hapus penilaian dulu karena foreign key
            $conn->query("DELETE FROM kriteria");
            
            // Insert semua kriteria baru
            $insert_success = true;
            foreach ($kriteria_list as $krit) {
                $nama = $conn->real_escape_string($krit['nama']);
                $bobot = (float)$krit['bobot'];
                $tipe = 'Benefit'; // Selalu Benefit
                
                $sql = "INSERT INTO kriteria (nama_kriteria, bobot, tipe) VALUES ('$nama', $bobot, '$tipe')";
                if ($conn->query($sql) !== TRUE) {
                    $insert_success = false;
                    $message = '<div class="alert error">Error: ' . $conn->error . '</div>';
                    break;
                }
            }
            
            if ($insert_success) {
                $message = '<div class="alert success">Semua data kriteria berhasil disimpan.</div>';
            }
        }
    }
}

// --- Ambil Data Kriteria (Read) ---
$kriteria_data = [];
$sql = "SELECT * FROM kriteria ORDER BY id_kriteria ASC";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $kriteria_data[] = $row;
    }
}

// Hitung total bobot saat ini
$total_bobot_current = 0;
foreach ($kriteria_data as $krit) {
    $total_bobot_current += (float)$krit['bobot'];
}

close_db_connection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kriteria - Sistem Penilaian Kinerja Karyawan</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Additional styles for kriteria page */
        .total-row {
            background-color: #e8f0fe !important;
            font-weight: bold;
        }
        
        .total-row td {
            border-top: 2px solid #1a73e8;
        }
        
        .total-valid {
            color: #1e8e3e;
            background-color: #e6f4ea;
        }
        
        .total-invalid {
            color: #d93025;
            background-color: #fce8e6;
        }
        
        .btn-manage {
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
        
        .btn-manage:hover {
            background-color: #0b3a8a;
        }
        
        .info-box {
            background-color: #e3f2fd;
            border-left: 4px solid #1a73e8;
            padding: 15px 20px;
            margin-top: 20px;
            border-radius: 4px;
        }
        
        .info-box p {
            margin: 0;
            color: #1565c0;
        }
        
        /* ===== Modal Styles ===== */
        .modal-large {
            width: 600px;
            max-width: 95%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        /* Editable Table in Modal */
        .editable-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .editable-table th, .editable-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        
        .editable-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        
        .editable-table tr:hover {
            background-color: #f9f9f9;
        }
        
        .editable-input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.95em;
            box-sizing: border-box;
        }
        
        .editable-input:focus {
            border-color: #1a73e8;
            outline: none;
            box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.2);
        }
        
        .bobot-input {
            width: 80px;
            text-align: center;
        }
        
        .modal-total-row {
            background-color: #e8f0fe !important;
            font-weight: bold;
        }
        
        .modal-total-row td {
            border-top: 2px solid #1a73e8;
        }
        
        .validation-box {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 0.95em;
        }
        
        .validation-box.valid {
            background-color: #e6f4ea;
            color: #1e8e3e;
            border: 1px solid #ceead6;
        }
        
        .validation-box.invalid {
            background-color: #fce8e6;
            color: #d93025;
            border: 1px solid #f5c6cb;
        }
        
        .btn-save-all {
            background-color: #1e8e3e;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 1.05em;
            cursor: pointer;
            transition: background-color 0.3s;
            width: 100%;
        }
        
        .btn-save-all:hover:not(:disabled) {
            background-color: #137333;
        }
        
        .btn-save-all:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        
        .btn-delete-row {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
        }
        
        .btn-delete-row:hover {
            background-color: #c82333;
        }
        
        .btn-add-row {
            background-color: #1a73e8;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95em;
            margin-bottom: 15px;
        }
        
        .btn-add-row:hover {
            background-color: #1557b0;
        }
        
        .no-data-message {
            padding: 20px;
            text-align: center;
            color: #666;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .divider {
            border: none;
            border-top: 1px solid #eee;
            margin: 15px 0;
        }
        
        .modal-note {
            background-color: #fff3cd;
            color: #856404;
            padding: 12px 15px;
            border-radius: 5px;
            font-size: 0.9em;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-content">
        <div class="card">
            <div class="card-header">
                <h2>DATA KRITERIA</h2>
                <button class="btn-manage" onclick="openKelolaModal()">
                    ⚙️ KELOLA KRITERIA
                </button>
            </div>
            <div class="card-body">
                <?php echo $message; ?>

                <?php if (count($kriteria_data) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">NO</th>
                                <th>NAMA KRITERIA</th>
                                <th style="width: 120px;">TIPE</th>
                                <th style="width: 120px;">BOBOT (W)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($kriteria_data as $kriteria): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo htmlspecialchars($kriteria['nama_kriteria']); ?></td>
                                    <td><?php echo htmlspecialchars($kriteria['tipe']); ?></td>
                                    <td><?php echo htmlspecialchars($kriteria['bobot']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="total-row">
                                <td colspan="3" style="text-align: right; padding-right: 20px;">TOTAL BOBOT</td>
                                <td class="<?php echo (abs($total_bobot_current - 1.0) <= 0.001) ? 'total-valid' : 'total-invalid'; ?>">
                                    <?php echo number_format($total_bobot_current, 2); ?>
                                    <?php echo (abs($total_bobot_current - 1.0) <= 0.001) ? '✅' : '❌'; ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                    
                    <div class="info-box">
                        <p>
                            <?php if (abs($total_bobot_current - 1.0) <= 0.001): ?>
                                ✅ Total bobot sudah valid (= 1.00). Klik tombol <strong>"KELOLA KRITERIA"</strong> untuk mengedit data.
                            <?php else: ?>
                                ⚠️ Total bobot harus = 1.00. Klik tombol <strong>"KELOLA KRITERIA"</strong> untuk menyesuaikan bobot.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="no-data-message">
                        <p>Belum ada data kriteria. Klik tombol <strong>"KELOLA KRITERIA"</strong> untuk menambahkan kriteria baru.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- Modal Kelola Kriteria -->
    <div id="kelolaKriteriaModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close-button" onclick="closeKelolaModal()">&times;</span>
            <h3>Kelola Kriteria</h3>
            
            <div class="modal-actions">
                <button type="button" class="btn-add-row" onclick="addKriteriaRow()">
                    ➕ Tambah Kriteria Baru
                </button>
            </div>
            
            <form method="POST" action="kriteria.php" id="kriteriaForm">
                <input type="hidden" name="kriteria_data" id="kriteriaDataInput">
                
                <table class="editable-table" id="kriteriaTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">NO</th>
                            <th>NAMA KRITERIA</th>
                            <th style="width: 100px;">BOBOT</th>
                            <th style="width: 70px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="kriteriaTableBody">
                        <!-- Rows will be populated by JavaScript -->
                    </tbody>
                    <tfoot>
                        <tr class="modal-total-row">
                            <td colspan="2" style="text-align: right; padding-right: 15px;">TOTAL BOBOT</td>
                            <td id="totalBobotCell" style="text-align: center;">
                                <span id="totalBobotValue">0.00</span>
                                <span id="totalBobotIcon">❌</span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                
                <div id="validationBox" class="validation-box invalid">
                    ❌ Total bobot harus = 1.00
                </div>
                
                <hr class="divider">
                
                <button type="submit" name="save_kriteria_json" id="btnSaveAll" class="btn-save-all" disabled>
                    💾 SIMPAN SEMUA PERUBAHAN
                </button>
                
                <div class="modal-note">
                    ⚠️ Perubahan hanya akan tersimpan setelah Anda menekan tombol "SIMPAN" dan total bobot = 1.00
                </div>
            </form>
        </div>
    </div>

    <script>
        // Data kriteria dari PHP
        let kriteriaData = <?php echo json_encode(array_map(function($k) {
            return ['id' => $k['id_kriteria'], 'nama' => $k['nama_kriteria'], 'bobot' => (float)$k['bobot']];
        }, $kriteria_data)); ?>;
        
        // Render tabel kriteria
        function renderKriteriaTable() {
            const tbody = document.getElementById('kriteriaTableBody');
            tbody.innerHTML = '';
            
            if (kriteriaData.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="no-data-message">Belum ada kriteria. Klik "Tambah Kriteria Baru" untuk menambahkan.</td></tr>';
            } else {
                kriteriaData.forEach((krit, index) => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${index + 1}</td>
                        <td>
                            <input type="text" 
                                   class="editable-input nama-input"
                                   value="${escapeHtml(krit.nama)}" 
                                   data-index="${index}"
                                   oninput="updateKriteriaData(${index}, 'nama', this.value)"
                                   required>
                        </td>
                        <td>
                            <input type="number" 
                                   class="editable-input bobot-input"
                                   step="0.01" 
                                   min="0" 
                                   max="1"
                                   value="${krit.bobot}"
                                   data-index="${index}"
                                   oninput="updateKriteriaData(${index}, 'bobot', parseFloat(this.value) || 0)"
                                   required>
                        </td>
                        <td style="text-align: center;">
                            <button type="button" class="btn-delete-row" onclick="deleteKriteriaRow(${index})" title="Hapus">
                                🗑️
                            </button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });
            }
            
            calculateTotalBobot();
        }
        
        // Escape HTML untuk mencegah XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Update data kriteria
        function updateKriteriaData(index, field, value) {
            kriteriaData[index][field] = value;
            calculateTotalBobot(); // Validasi setiap kali ada perubahan
        }
        
        // Tambah baris kriteria baru
        function addKriteriaRow() {
            let baseName = 'Kriteria Baru';
            let newName = baseName;
            let counter = 1;
            
            // Generate unique default name
            while (kriteriaData.some(item => item.nama.toLowerCase() === newName.toLowerCase())) {
                counter++;
                newName = `${baseName} ${counter}`;
            }

            kriteriaData.push({
                id: null, // null = kriteria baru
                nama: newName,
                bobot: 0
            });
            renderKriteriaTable();
            
            // Focus ke input nama kriteria yang baru ditambahkan
            setTimeout(() => {
                const inputs = document.querySelectorAll('.nama-input');
                if (inputs.length > 0) {
                    inputs[inputs.length - 1].focus();
                    inputs[inputs.length - 1].select();
                }
            }, 100);
        }
        
        // Hapus baris kriteria
        function deleteKriteriaRow(index) {
            if (kriteriaData.length <= 1) {
                alert('Minimal harus ada 1 kriteria!');
                return;
            }
            
            const nama = kriteriaData[index].nama;
            if (nama) {
                kriteriaData.splice(index, 1);
                renderKriteriaTable();
            }
        }
        
        // Hitung total bobot dan Validasi
        function calculateTotalBobot() {
            let total = 0;
            const names = [];
            let hasDuplicate = false;
            let duplicateName = '';
            
            kriteriaData.forEach(krit => {
                total += parseFloat(krit.bobot) || 0;
                
                // Cek duplikat
                const lowerName = (krit.nama || '').trim().toLowerCase();
                if (lowerName) {
                    if (names.includes(lowerName)) {
                        hasDuplicate = true;
                        duplicateName = krit.nama;
                    } else {
                        names.push(lowerName);
                    }
                }
            });
            
            const totalValue = document.getElementById('totalBobotValue');
            const totalIcon = document.getElementById('totalBobotIcon');
            const validationBox = document.getElementById('validationBox');
            const btnSaveAll = document.getElementById('btnSaveAll');
            
            // Update tampilan total bobot
            totalValue.textContent = total.toFixed(2);
            
            // Logika Validasi
            const isValidTotal = Math.abs(total - 1.0) <= 0.001;
            const diff = Math.abs(total - 1.0);
            const hasEmptyName = kriteriaData.some(k => !k.nama || k.nama.trim() === '');
            
            btnSaveAll.disabled = true; // Default disable
            
            if (kriteriaData.length === 0) {
                totalIcon.textContent = '❌';
                validationBox.className = 'validation-box invalid';
                validationBox.innerHTML = '❌ Minimal harus ada 1 kriteria.';
            } else if (hasEmptyName) {
                totalIcon.textContent = '❌';
                validationBox.className = 'validation-box invalid';
                validationBox.innerHTML = '❌ Nama kriteria tidak boleh kosong.';
            } else if (hasDuplicate) {
                totalIcon.textContent = '❌';
                validationBox.className = 'validation-box invalid';
                validationBox.innerHTML = '❌ Nama kriteria: "' + escapeHtml(duplicateName) + '" sudah ada. Harap gunakan nama lain.';
            } else if (isValidTotal) {
                totalIcon.textContent = '✅';
                validationBox.className = 'validation-box valid';
                validationBox.innerHTML = '✅ Validasi Sukses: Total bobot = 1.00 dan tidak ada nama duplikat.';
                btnSaveAll.disabled = false; // Enable tombol hanya jika semua valid
            } else if (total < 1) {
                totalIcon.textContent = '⚠️';
                validationBox.className = 'validation-box invalid';
                validationBox.innerHTML = '⚠️ Total bobot kurang. Saat ini: ' + total.toFixed(2) + ' (kurang ' + diff.toFixed(2) + ')';
            } else {
                totalIcon.textContent = '❌';
                validationBox.className = 'validation-box invalid';
                validationBox.innerHTML = '❌ Total bobot lebih. Saat ini: ' + total.toFixed(2) + ' (lebih ' + diff.toFixed(2) + ')';
            }
        }
        
        // Buka modal
        function openKelolaModal() {
            // Reset data dari database
            kriteriaData = <?php echo json_encode(array_map(function($k) {
                return ['id' => $k['id_kriteria'], 'nama' => $k['nama_kriteria'], 'bobot' => (float)$k['bobot']];
            }, $kriteria_data)); ?>;
            
            renderKriteriaTable();
            document.getElementById('kelolaKriteriaModal').style.display = 'flex';
        }
        
        // Tutup modal
        function closeKelolaModal() {
            // Cek apakah ada perubahan
            const originalData = <?php echo json_encode(array_map(function($k) {
                return ['id' => $k['id_kriteria'], 'nama' => $k['nama_kriteria'], 'bobot' => (float)$k['bobot']];
            }, $kriteria_data)); ?>;
            
            const hasChanges = JSON.stringify(kriteriaData) !== JSON.stringify(originalData);
            
            if (hasChanges) {
                if (!confirm('Ada perubahan yang belum disimpan. Yakin ingin menutup?')) {
                    return;
                }
            }
            
            document.getElementById('kelolaKriteriaModal').style.display = 'none';
        }
        
        // Handle form submit
        document.getElementById('kriteriaForm').addEventListener('submit', function(e) {
            // Validate again
            let total = 0;
            kriteriaData.forEach(krit => {
                total += parseFloat(krit.bobot) || 0;
            });
            
            if (Math.abs(total - 1.0) > 0.001) {
                e.preventDefault();
                alert('Total bobot harus = 1.00!\nTotal saat ini: ' + total.toFixed(2));
                return;
            }
            
            // Check empty names
            const hasEmptyName = kriteriaData.some(k => !k.nama || k.nama.trim() === '');
            if (hasEmptyName) {
                e.preventDefault();
                alert('Nama kriteria tidak boleh kosong!');
                return;
            }
            
            // Set JSON data
            document.getElementById('kriteriaDataInput').value = JSON.stringify(kriteriaData);
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeKelolaModal();
            }
        }
    </script>
</body>
</html>