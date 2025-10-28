-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 28 Okt 2025 pada 09.45
-- Versi server: 10.4.24-MariaDB
-- Versi PHP: 8.1.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `eperpus`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `buku`
--

CREATE TABLE `buku` (
  `buku_id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `pengarang` varchar(60) NOT NULL,
  `penerbit` varchar(60) NOT NULL,
  `tahun_terbit` int(11) NOT NULL,
  `sinopsis` text NOT NULL,
  `kategori` varchar(25) NOT NULL,
  `gambar_sampul` varchar(255) NOT NULL,
  `file_pdf` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `buku`
--

INSERT INTO `buku` (`buku_id`, `judul`, `pengarang`, `penerbit`, `tahun_terbit`, `sinopsis`, `kategori`, `gambar_sampul`, `file_pdf`) VALUES
(1, 'Serigala Peniru dan Keluarga Kambing', 'Minjung Yoo', 'Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi', 2021, 'Buku cerita ini mengisahkan tentang Ibu Kambing yang tinggal bahagia bersama anak-anaknya di sebuah gubuk di dalam hutan. Suatu hari, Ibu Kambing harus pergi keluar dan meninggalkan anak-anaknya sendirian di rumah. Si Kambing Bungsu, karena tidak ingin berpisah, memutuskan untuk bersembunyi.\r\nMengetahui Ibu Kambing pergi, seekor Serigala Peniru mendatangi rumah mereka. Serigala itu lalu meniru suara Ibu Kambing untuk mengelabui anak-anak kambing agar membukakan pintu. Suara si Serigala sangat mirip dengan suara Ibu Kambing , sehingga anak-anak kambing tertipu dan membukakan pintu. Serigala itu pun berhasil menangkap mereka semua, kecuali si Bungsu yang sedang bersembunyi.\r\nKetika Ibu Kambing kembali, ia mendengar bahwa anak-anaknya telah ditangkap. Ia segera membawa air panas dan menghampiri Serigala. Ibu Kambing menemukan Serigala yang belum pergi jauh. Saat Serigala lengah , Ibu Kambing dengan penuh keberanian menyiramkan air panas ke arahnya dan berhasil mengusir si Serigala Peniru.\r\nAnak-anak Kambing pun berhasil diselamatkan. Setelah kejadian itu, Ibu Kambing memberi peringatan kepada anak-anaknya agar tidak asal percaya suara palsu dan harus memastikan identitas siapa pun. Berkat Ibu Kambing yang pemberani dan lembut, anak-anak kambing (termasuk si Bungsu) menjadi anak-anak yang cerdas. Cerita ini ditutup dengan harapan agar pembaca juga bisa menjadi orang yang bijaksana dan tidak mudah tertipu oleh berita palsu.', 'Fiksi', 'serigala_peniru_dan_keluarga_kambing/sampul_1761582741.png', 'serigala_peniru_dan_keluarga_kambing/buku_1761582741.pdf'),
(2, 'Karena Anggrek Ibu', 'Debby Lukito Goeyardi', 'Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi', 2022, 'Buku  Karena Anggrek Ibu mengisahkan seorang anak laki-laki bernama Janu , yang hobi melukis dan menjadi pendiam sejak ayahnya meninggal. Suatu hari, Janu kebingungan karena lupa memberi tahu ibunya tentang biaya darmawisata sekolah sebesar Rp800.000,00. Ia tidak ingin merepotkan ibunya , yang sangat menyayangi koleksi anggreknya sebagai kenangan akan almarhum suaminya dan menolak untuk menjualnya. Atas saran ibunya untuk memanfaatkan  Bazaar Day  sekolah , Janu mendapat ide untuk tidak menjual anggrek ibunya, melainkan menjual lukisan-lukisan hasil karyanya yang terinspirasi dari anggrek-anggrek tersebut , serta membuat kartu ucapan. Meskipun awalnya ragu , semua karya Janu laris terjual di bazaar , dan ia berhasil mengumpulkan uang sebesar Rp720.000,00 (termasuk tabungannya) untuk biaya darmawisata.', 'Fiksi', 'karena_anggrek_ibu/sampul_1761631206_665.png', 'karena_anggrek_ibu/buku_1761586669.pdf'),
(4, 'Cahaya Cahaya Kecil', 'saya', 'Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi', 2022, 'coba aja', 'Fiksi', 'cahaya_cahaya_kecil/sampul_1761638235.png', 'cahaya_cahaya_kecil/buku_1761638235.pdf');

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman`
--

CREATE TABLE `peminjaman` (
  `pinjam_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `buku_id` int(11) NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date NOT NULL,
  `status_buku` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `peminjaman`
--

INSERT INTO `peminjaman` (`pinjam_id`, `user_id`, `buku_id`, `tanggal_pinjam`, `tanggal_kembali`, `status_buku`) VALUES
(1, 1, 2, '2025-10-27', '2025-10-27', 'Dikembalikan'),
(2, 1, 2, '2025-10-27', '2025-11-03', 'Dipinjam'),
(3, 2, 2, '2025-10-28', '2025-11-04', 'Dipinjam'),
(4, 1, 4, '2025-10-28', '2025-10-28', 'Dikembalikan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ulasan`
--

CREATE TABLE `ulasan` (
  `ulasan_id` int(11) NOT NULL,
  `pinjam_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `teks_ulasan` text NOT NULL,
  `tanggal_dibuat` date NOT NULL,
  `tanggal_diupdate` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `ulasan`
--

INSERT INTO `ulasan` (`ulasan_id`, `pinjam_id`, `rating`, `teks_ulasan`, `tanggal_dibuat`, `tanggal_diupdate`) VALUES
(1, 1, 4, 'kerennn', '2025-10-27', '2025-10-27'),
(2, 4, 4, 'baguusss', '2025-10-28', '2025-10-28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `user_id` int(11) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `nama` varchar(60) NOT NULL,
  `role` enum('admin','anggota') NOT NULL,
  `username` varchar(30) NOT NULL,
  `email` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `user`
--

INSERT INTO `user` (`user_id`, `foto`, `nama`, `role`, `username`, `email`, `password`) VALUES
(1, '1761580647_8936.jpg', 'Muhammad Wijaya', 'admin', 'Jay', 'muhw05@gmail.com', '$2y$10$d5ZMnQzG3ARgESIS3X47juiFjcobiSfz1LPDhvoUh8wlRy6BX/Lri'),
(2, '1761581671_1212.jpg', 'Alek', 'anggota', 'alek1234', 'alek@gmail.com', '$2y$10$b/FbDZf10gRaMiy7OY1gtumIiG/JHm.7qfMyrq/nw4p3AqOW.iXu2'),
(5, '1761639050_2748.jpg', 'Rian Muhammad', 'anggota', 'siapa', 'nyobaaja@gmail.com', '$2y$10$mfPXJOG9s.x.nEmDzB6tEuIklqPNp8XBAZzX9W2nRaRg6jGQJSAR2');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`buku_id`);

--
-- Indeks untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`pinjam_id`),
  ADD KEY `fk_user` (`user_id`),
  ADD KEY `fk_buku` (`buku_id`);

--
-- Indeks untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`ulasan_id`),
  ADD KEY `fk_ulasan` (`pinjam_id`);

--
-- Indeks untuk tabel `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `buku`
--
ALTER TABLE `buku`
  MODIFY `buku_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `pinjam_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `ulasan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_buku` FOREIGN KEY (`buku_id`) REFERENCES `buku` (`buku_id`),
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`);

--
-- Ketidakleluasaan untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `fk_ulasan` FOREIGN KEY (`pinjam_id`) REFERENCES `peminjaman` (`pinjam_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
