-- Seed Data untuk Sistem Penilaian Kinerja Karyawan
-- Jalankan script ini untuk mengisi data contoh

-- Hapus data lama
DELETE FROM hasil;
DELETE FROM penilaian;
DELETE FROM kriteria;
DELETE FROM karyawan;

-- Reset auto increment
ALTER TABLE karyawan AUTO_INCREMENT = 1;
ALTER TABLE kriteria AUTO_INCREMENT = 1;
ALTER TABLE penilaian AUTO_INCREMENT = 1;
ALTER TABLE hasil AUTO_INCREMENT = 1;

-- =============================================
-- Data Kriteria
-- =============================================
INSERT INTO kriteria (nama_kriteria, bobot, tipe) VALUES
('Kedisiplinan', 0.25, 'Benefit'),      -- C1
('Kualitas Kerja', 0.30, 'Benefit'),    -- C2
('Tanggung Jawab', 0.20, 'Benefit'),    -- C3
('Kerja Sama', 0.15, 'Benefit'),        -- C4
('Inisiatif', 0.10, 'Benefit');         -- C5

-- =============================================
-- Data Karyawan
-- =============================================
INSERT INTO karyawan (nama_karyawan, jabatan) VALUES
('Karyawan A', 'Staff'),
('Karyawan B', 'Staff'),
('Karyawan C', 'Staff');

-- =============================================
-- Data Penilaian
-- =============================================
-- Karyawan A (id=1): C1=80, C2=85, C3=75, C4=90, C5=80
INSERT INTO penilaian (id_karyawan, id_kriteria, nilai) VALUES
(1, 1, 80),
(1, 2, 85),
(1, 3, 75),
(1, 4, 90),
(1, 5, 80);

-- Karyawan B (id=2): C1=85, C2=80, C3=80, C4=85, C5=85
INSERT INTO penilaian (id_karyawan, id_kriteria, nilai) VALUES
(2, 1, 85),
(2, 2, 80),
(2, 3, 80),
(2, 4, 85),
(2, 5, 85);

-- Karyawan C (id=3): C1=90, C2=75, C3=65, C4=80, C5=75
INSERT INTO penilaian (id_karyawan, id_kriteria, nilai) VALUES
(3, 1, 90),
(3, 2, 75),
(3, 3, 65),
(3, 4, 80),
(3, 5, 75);

-- =============================================
-- Verifikasi Data
-- =============================================
SELECT 'Data Kriteria:' as '';
SELECT id_kriteria as 'Kode', nama_kriteria as 'Kriteria', bobot as 'Bobot', tipe as 'Tipe' FROM kriteria;

SELECT 'Data Karyawan:' as '';
SELECT id_karyawan as 'ID', nama_karyawan as 'Nama', jabatan as 'Jabatan' FROM karyawan;

SELECT 'Data Penilaian:' as '';
SELECT k.nama_karyawan as 'Karyawan', kr.nama_kriteria as 'Kriteria', p.nilai as 'Nilai'
FROM penilaian p
JOIN karyawan k ON p.id_karyawan = k.id_karyawan
JOIN kriteria kr ON p.id_kriteria = kr.id_kriteria
ORDER BY k.id_karyawan, kr.id_kriteria;
