<?php
session_start();
require_once 'config/database.php';

// Pengecekan Autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = ''; // Untuk pesan sukses atau error

// --- Logika Tambah Karyawan (Create) ---
if (isset($_POST['add_karyawan'])) {
    $nama_karyawan = $conn->real_escape_string($_POST['nama_karyawan']);
    $jabatan = $conn->real_escape_string($_POST['jabatan']);

    // Cek duplikat nama
    $check_sql = "SELECT id_karyawan FROM karyawan WHERE nama_karyawan = '$nama_karyawan'";
    $check_result = $conn->query($check_sql);

    if ($check_result && $check_result->num_rows > 0) {
        $message = '<div class="alert error">Nama karyawan "' . htmlspecialchars($nama_karyawan) . '" sudah ada.</div>';
    } else {
        $sql = "INSERT INTO karyawan (nama_karyawan, jabatan) VALUES ('$nama_karyawan', '$jabatan')";
        if ($conn->query($sql) === TRUE) {
            $message = '<div class="alert success">Data karyawan berhasil ditambahkan.</div>';
        } else {
            $message = '<div class="alert error">Error: ' . $sql . '<br>' . $conn->error . '</div>';
        }
    }
}

// --- Logika Update Karyawan (Update) ---
if (isset($_POST['edit_karyawan'])) {
    $id_karyawan = $conn->real_escape_string($_POST['id_karyawan']);
    $nama_karyawan = $conn->real_escape_string($_POST['nama_karyawan']);
    $jabatan = $conn->real_escape_string($_POST['jabatan']);

    // Cek duplikat nama (kecualikan karyawan yang sedang diedit)
    $check_sql = "SELECT id_karyawan FROM karyawan WHERE nama_karyawan = '$nama_karyawan' AND id_karyawan != $id_karyawan";
    $check_result = $conn->query($check_sql);

    if ($check_result && $check_result->num_rows > 0) {
        $message = '<div class="alert error">Nama karyawan "' . htmlspecialchars($nama_karyawan) . '" sudah digunakan karyawan lain.</div>';
    } else {
        $sql = "UPDATE karyawan SET nama_karyawan = '$nama_karyawan', jabatan = '$jabatan' WHERE id_karyawan = $id_karyawan";
        if ($conn->query($sql) === TRUE) {
            $message = '<div class="alert success">Data karyawan berhasil diperbarui.</div>';
        } else {
            $message = '<div class="alert error">Error: ' . $sql . '<br>' . $conn->error . '</div>';
        }
    }
}

// --- Logika Hapus Karyawan (Delete) ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_karyawan = $conn->real_escape_string($_GET['id']);

    // Hapus juga data terkait di tabel penilaian dan hasil (jika ada) untuk menjaga integritas data
    $conn->query("DELETE FROM penilaian WHERE id_karyawan = $id_karyawan");
    $conn->query("DELETE FROM hasil WHERE id_karyawan = $id_karyawan");

    $sql = "DELETE FROM karyawan WHERE id_karyawan = $id_karyawan";
    if ($conn->query($sql) === TRUE) {
        $message = '<div class="alert success">Data karyawan berhasil dihapus.</div>';
    } else {
        $message = '<div class="alert error">Error: ' . $sql . '<br>' . $conn->error . '</div>';
    }
    // Redirect untuk menghindari pengiriman ulang form/delete jika halaman direfresh
    header('Location: karyawan.php');
    exit();
}

// --- Ambil Data Karyawan (Read) ---
$karyawan_data = [];
$search_query = '';
if (isset($_GET['search'])) {
    $search_query = $conn->real_escape_string($_GET['search']);
    $sql = "SELECT * FROM karyawan WHERE nama_karyawan LIKE '%$search_query%' OR jabatan LIKE '%$search_query%' ORDER BY id_karyawan DESC";
} else {
    $sql = "SELECT * FROM karyawan ORDER BY id_karyawan DESC";
}

$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $karyawan_data[] = $row;
    }
}

close_db_connection($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Karyawan - Sistem Penilaian Kinerja Karyawan</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Optional: Add specific CSS for tables or forms if needed -->
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="main-content">
        <div class="card">
            <div class="card-header">
                <h2>DATA KARYAWAN</h2>
                <!-- Form Tambah Karyawan -->
                <button class="btn-primary" onclick="openModal('addKaryawanModal')">
                    + TAMBAH KARYAWAN
                </button>
            </div>
            <div class="card-body">
                <?php echo $message; ?>

                <!-- Search Form -->
                <form method="GET" action="karyawan.php" class="search-form">
                    <input type="text" name="search" placeholder="Cari karyawan..." style="width: 100%;" value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit" class="btn-secondary">Cari</button>
                </form>

                <!-- Tabel Data Karyawan -->
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>ID KARYAWAN</th>
                            <th>NAMA</th>
                            <th>JABATAN</th>
                            <th>AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($karyawan_data) > 0): ?>
                            <?php $no = 1; foreach ($karyawan_data as $karyawan): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>K<?php echo str_pad($karyawan['id_karyawan'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($karyawan['nama_karyawan']); ?></td>
                                    <td><?php echo htmlspecialchars($karyawan['jabatan']); ?></td>
                                    <td>
                                        <button class="btn-action edit" onclick="openEditModal(<?php echo $karyawan['id_karyawan']; ?>, '<?php echo htmlspecialchars($karyawan['nama_karyawan'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($karyawan['jabatan'], ENT_QUOTES); ?>')">Ubah</button>
                                        <a href="karyawan.php?action=delete&id=<?php echo $karyawan['id_karyawan']; ?>" class="btn-action delete" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini? Semua data penilaian dan hasil terkait juga akan dihapus.');">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">Tidak ada data karyawan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <!-- Modal Tambah Karyawaan -->
    <div id="addKaryawanModal" class="modal">
        <div class="modal-content modal-large">
            <span class="close-button" onclick="closeModal('addKaryawanModal')">&times;</span>
            <h3>Tambah Karyawan Baru</h3>
            <form method="POST" action="karyawan.php">
                <div class="form-group">
                    <label for="add_nama_karyawan">Nama Karyawan:</label>
                    <input type="text" id="add_nama_karyawan" name="nama_karyawan" required>
                </div>
                <div class="form-group">
                    <label for="add_jabatan">Jabatan:</label>
                    <input type="text" id="add_jabatan" name="jabatan" required>
                </div>
                <button type="submit" name="add_karyawan" class="btn-primary">Tambah</button>
            </form>
        </div>
    </div>

    <!-- Modal Edit Karyawan -->
    <div id="editKaryawanModal" class="modal">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal('editKaryawanModal')">&times;</span>
            <h3>Edit Karyawan</h3>
            <form method="POST" action="karyawan.php">
                <input type="hidden" id="edit_id_karyawan" name="id_karyawan">
                <div class="form-group">
                    <label for="edit_nama_karyawan">Nama Karyawan:</label>
                    <input type="text" id="edit_nama_karyawan" name="nama_karyawan" required>
                </div>
                <div class="form-group">
                    <label for="edit_jabatan">Jabatan:</label>
                    <input type="text" id="edit_jabatan" name="jabatan" required>
                </div>
                <button type="submit" name="edit_karyawan" class="btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <script>
        // JavaScript untuk Modal
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function openEditModal(id, nama, jabatan) {
            document.getElementById('edit_id_karyawan').value = id;
            document.getElementById('edit_nama_karyawan').value = nama;
            document.getElementById('edit_jabatan').value = jabatan;
            openModal('editKaryawanModal');
        }

        // Tutup modal jika user mengklik di luar area modal
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>