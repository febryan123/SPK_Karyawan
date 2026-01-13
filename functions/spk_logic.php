<?php

// Fungsi untuk mendapatkan semua data yang dibutuhkan untuk perhitungan
function get_spk_data($conn) {
    $data = [
        'karyawan' => [],
        'kriteria' => [],
        'penilaian' => []
    ];

    // Ambil data karyawan
    $result_karyawan = $conn->query("SELECT id_karyawan, nama_karyawan FROM karyawan ORDER BY id_karyawan ASC");
    while ($row = $result_karyawan->fetch_assoc()) {
        $data['karyawan'][$row['id_karyawan']] = $row;
    }

    // Ambil data kriteria
    $result_kriteria = $conn->query("SELECT id_kriteria, nama_kriteria, bobot, tipe FROM kriteria ORDER BY id_kriteria ASC");
    while ($row = $result_kriteria->fetch_assoc()) {
        $data['kriteria'][$row['id_kriteria']] = $row;
    }

    // Ambil data penilaian
    $result_penilaian = $conn->query("SELECT id_karyawan, id_kriteria, nilai FROM penilaian ORDER BY id_karyawan ASC, id_kriteria ASC");
    while ($row = $result_penilaian->fetch_assoc()) {
        $data['penilaian'][$row['id_karyawan']][$row['id_kriteria']] = $row['nilai'];
    }

    return $data;
}

// --- FUNGSI PERHITUNGAN SAW (Normalisasi dan Pembobotan) ---
function calculate_saw_normalization($spk_data) {
    $karyawan = $spk_data['karyawan'];
    $kriteria = $spk_data['kriteria'];
    $penilaian = $spk_data['penilaian'];

    $kriteria_ids = array_keys($kriteria);
    $karyawan_ids = array_keys($karyawan);

    // Langkah 1: Cari nilai Max dan Min untuk setiap kriteria
    $min_max_per_kriteria = [];
    foreach ($kriteria_ids as $krid) {
        $current_kriteria_values = [];
        foreach ($karyawan_ids as $kid) {
            $current_kriteria_values[] = $penilaian[$kid][$krid] ?? 0;
        }
        $min_max_per_kriteria[$krid]['max'] = !empty($current_kriteria_values) ? max($current_kriteria_values) : 0;
        $min_max_per_kriteria[$krid]['min'] = !empty($current_kriteria_values) ? min($current_kriteria_values) : 0;
    }

    // Langkah 2: Normalisasi SAW (R)
    // Benefit: Rij = Xij / Max(Xij)
    // Cost: Rij = Min(Xij) / Xij
    $normalisasi_saw = [];
    foreach ($karyawan_ids as $kid) {
        foreach ($kriteria_ids as $krid) {
            $nilai_xij = $penilaian[$kid][$krid] ?? 0;
            $max_xij = $min_max_per_kriteria[$krid]['max'];
            $min_xij = $min_max_per_kriteria[$krid]['min'];

            if ($kriteria[$krid]['tipe'] == 'Benefit') {
                $normalisasi_saw[$kid][$krid] = ($max_xij == 0) ? 0 : ($nilai_xij / $max_xij);
            } else { // Cost
                $normalisasi_saw[$kid][$krid] = ($nilai_xij == 0) ? 0 : ($min_xij / $nilai_xij);
            }
        }
    }

    // Langkah 3: Pembobotan SAW (V = R × W)
    $matriks_terbobot_saw = [];
    foreach ($karyawan_ids as $kid) {
        foreach ($kriteria_ids as $krid) {
            $matriks_terbobot_saw[$kid][$krid] = $normalisasi_saw[$kid][$krid] * $kriteria[$krid]['bobot'];
        }
    }

    // Hitung skor akhir SAW (untuk perbandingan)
    $skor_saw = [];
    foreach ($karyawan_ids as $kid) {
        $total_skor = 0;
        foreach ($kriteria_ids as $krid) {
            $total_skor += $matriks_terbobot_saw[$kid][$krid];
        }
        $skor_saw[$kid] = round($total_skor, 4);
    }
    
    arsort($skor_saw); // Urutkan dari terbesar ke terkecil

    $results_saw = [];
    $rank_saw = 1;
    foreach ($skor_saw as $kid => $skor) {
        $results_saw[] = [
            'id_karyawan' => $kid,
            'nama_karyawan' => $karyawan[$kid]['nama_karyawan'],
            'skor_saw' => $skor,
            'peringkat_saw' => $rank_saw++
        ];
    }

    return [
        'results' => $results_saw,
        'matriks_terbobot' => $matriks_terbobot_saw,
        'normalisasi' => $normalisasi_saw
    ];
}

// --- FUNGSI PERHITUNGAN TOPSIS (menggunakan hasil SAW sebagai input) ---
function calculate_topsis($spk_data, $matriks_terbobot_saw) {
    $karyawan = $spk_data['karyawan'];
    $kriteria = $spk_data['kriteria'];

    $kriteria_ids = array_keys($kriteria);
    $karyawan_ids = array_keys($karyawan);

    // Langkah 1: Menentukan Solusi Ideal Positif (A+) dan Negatif (A-)
    // A+ = Max untuk Benefit, Min untuk Cost
    // A- = Min untuk Benefit, Max untuk Cost
    $solusi_ideal_positif = [];
    $solusi_ideal_negatif = [];

    foreach ($kriteria_ids as $krid) {
        $temp_values = [];
        foreach ($karyawan_ids as $kid) {
            $temp_values[] = $matriks_terbobot_saw[$kid][$krid];
        }

        if (empty($temp_values)) {
            $solusi_ideal_positif[$krid] = 0;
            $solusi_ideal_negatif[$krid] = 0;
            continue;
        }

        if ($kriteria[$krid]['tipe'] == 'Benefit') {
            $solusi_ideal_positif[$krid] = max($temp_values);
            $solusi_ideal_negatif[$krid] = min($temp_values);
        } else { // Cost
            $solusi_ideal_positif[$krid] = min($temp_values);
            $solusi_ideal_negatif[$krid] = max($temp_values);
        }
    }

    // Langkah 2: Menghitung Jarak ke Solusi Ideal Positif (D+) dan Negatif (D-)
    // D+ = sqrt(sum((Vij - A+j)^2))
    // D- = sqrt(sum((Vij - A-j)^2))
    $jarak_positif = [];
    $jarak_negatif = [];

    foreach ($karyawan_ids as $kid) {
        $sum_sq_pos = 0;
        $sum_sq_neg = 0;
        
        foreach ($kriteria_ids as $krid) {
            $sum_sq_pos += pow(($matriks_terbobot_saw[$kid][$krid] - $solusi_ideal_positif[$krid]), 2);
            $sum_sq_neg += pow(($matriks_terbobot_saw[$kid][$krid] - $solusi_ideal_negatif[$krid]), 2);
        }
        
        $jarak_positif[$kid] = sqrt($sum_sq_pos);
        $jarak_negatif[$kid] = sqrt($sum_sq_neg);
    }

    // Langkah 3: Menghitung Nilai Preferensi (Ci)
    // Ci = D- / (D+ + D-)
    $nilai_preferensi = [];
    foreach ($karyawan_ids as $kid) {
        $total_jarak = $jarak_positif[$kid] + $jarak_negatif[$kid];
        if ($total_jarak == 0) {
            $nilai_preferensi[$kid] = 0;
        } else {
            $nilai_preferensi[$kid] = $jarak_negatif[$kid] / $total_jarak;
        }
    }

    // Langkah 4: Perangkingan
    arsort($nilai_preferensi); // Urutkan dari terbesar ke terkecil

    $results = [];
    $rank = 1;
    foreach ($nilai_preferensi as $kid => $preferensi) {
        $results[] = [
            'id_karyawan' => $kid,
            'nama_karyawan' => $karyawan[$kid]['nama_karyawan'],
            'nilai_preferensi' => round($preferensi, 4),
            'd_plus' => round($jarak_positif[$kid], 4),
            'd_minus' => round($jarak_negatif[$kid], 4),
            'peringkat' => $rank++
        ];
    }

    return [
        'status' => 'success',
        'results' => $results,
        'ideal_positif' => $solusi_ideal_positif,
        'ideal_negatif' => $solusi_ideal_negatif
    ];
}

// --- FUNGSI UTAMA: Perhitungan SPK (SAW + TOPSIS) ---
function calculate_spk($spk_data) {
    $karyawan = $spk_data['karyawan'];
    $kriteria = $spk_data['kriteria'];
    $penilaian = $spk_data['penilaian'];

    $num_karyawan = count($karyawan);
    $num_kriteria = count($kriteria);

    if ($num_karyawan === 0 || $num_kriteria === 0) {
        return ['status' => 'error', 'message' => 'Tidak ada data karyawan atau kriteria untuk dihitung.'];
    }

    // Pastikan setiap karyawan memiliki nilai untuk setiap kriteria
    $kriteria_ids = array_keys($kriteria);
    $karyawan_ids = array_keys($karyawan);
    
    foreach ($karyawan_ids as $kid) {
        foreach ($kriteria_ids as $krid) {
            if (!isset($penilaian[$kid][$krid])) {
                $penilaian[$kid][$krid] = 0; // Default 0 jika tidak ada nilai
            }
        }
    }
    
    // Update penilaian di spk_data
    $spk_data['penilaian'] = $penilaian;

    // TAHAP 1: Perhitungan SAW (Normalisasi dan Pembobotan)
    $saw_output = calculate_saw_normalization($spk_data);
    $matriks_terbobot_saw = $saw_output['matriks_terbobot'];

    // TAHAP 2: Perhitungan TOPSIS (menggunakan hasil SAW)
    $topsis_output = calculate_topsis($spk_data, $matriks_terbobot_saw);

    return $topsis_output;
}

?>