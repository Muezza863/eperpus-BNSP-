<?php
session_start();
include 'konek.php'; 

if (!isset($_SESSION['user_id'])) {
    $buku_id_redirect = isset($_POST['buku_id']) ? '?id='.(int)$_POST['buku_id'] : '';
    header("Location: login.php?pesan=harus_login&redirect=detail_buku.php".$buku_id_redirect);
    exit;
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['buku_id'])) {

    $buku_id = (int)$_POST['buku_id'];
    $user_id = (int)$_SESSION['user_id'];
    
    // --- Hitung Tanggal Pinjam dan Kembali ---
    $tanggal_pinjam_dt = new DateTime(); 
    $tanggal_pinjam = $tanggal_pinjam_dt->format('Y-m-d H:i:s'); 
    
    $tanggal_kembali_dt = clone $tanggal_pinjam_dt; 
    $tanggal_kembali_dt->modify('+7 days'); 
    $tanggal_kembali = $tanggal_kembali_dt->format('Y-m-d H:i:s'); 
    // --- Akhir Hitung Tanggal ---

    $status_buku = 'Dipinjam';

    
    $query_cek_buku = "SELECT file_pdf FROM buku WHERE buku_id = ?";
    $stmt_cek_buku = mysqli_prepare($konek, $query_cek_buku);
    mysqli_stmt_bind_param($stmt_cek_buku, "i", $buku_id);
    mysqli_stmt_execute($stmt_cek_buku);
    $result_cek_buku = mysqli_stmt_get_result($stmt_cek_buku);
    $buku_data = mysqli_fetch_assoc($result_cek_buku);
    mysqli_stmt_close($stmt_cek_buku);

    if (!$buku_data) {
        header("Location: detail_buku.php?id=" . $buku_id . "&pesan=buku_tidak_ditemukan");
        exit;
    }
    
    
    $pdfPath = "../img/buku/" . htmlspecialchars($buku_data['file_pdf']); 
    if (empty($buku_data['file_pdf']) || !file_exists($pdfPath)) {
        header("Location: detail_buku.php?id=" . $buku_id . "&pesan=file_tidak_tersedia");
        exit;
    }

    
    $query_cek_pinjam = "SELECT 1 FROM peminjaman 
                         WHERE user_id = ? AND buku_id = ? AND status_buku = 'Dipinjam' 
                         LIMIT 1";
    $stmt_cek_pinjam = mysqli_prepare($konek, $query_cek_pinjam);
    mysqli_stmt_bind_param($stmt_cek_pinjam, "ii", $user_id, $buku_id);
    mysqli_stmt_execute($stmt_cek_pinjam);
    mysqli_stmt_store_result($stmt_cek_pinjam); 

    if (mysqli_stmt_num_rows($stmt_cek_pinjam) > 0) {
        mysqli_stmt_close($stmt_cek_pinjam);
        mysqli_close($konek);
        header("Location: detail_buku.php?id=" . $buku_id . "&pesan=sudah_dipinjam");
        exit;
    }
    mysqli_stmt_close($stmt_cek_pinjam);

    
    $query_insert = "INSERT INTO peminjaman (user_id, buku_id, tanggal_pinjam, tanggal_kembali, status_buku) 
                     VALUES (?, ?, ?, ?, ?)"; 
    $stmt_insert = mysqli_prepare($konek, $query_insert);
    
    if ($stmt_insert) {

        mysqli_stmt_bind_param($stmt_insert, "iisss", 
            $user_id, 
            $buku_id, 
            $tanggal_pinjam, 
            $tanggal_kembali, 
            $status_buku
        );
        
        if (mysqli_stmt_execute($stmt_insert)) {
            mysqli_stmt_close($stmt_insert);
            mysqli_close($konek);
            header("Location: detail_buku.php?id=" . $buku_id . "&pesan=pinjam_sukses");
            exit;
        } else {
            $error_msg = mysqli_stmt_error($stmt_insert);
            mysqli_stmt_close($stmt_insert);
            mysqli_close($konek);
            header("Location: detail_buku.php?id=" . $buku_id . "&pesan=pinjam_gagal&err=" . urlencode($error_msg));
            exit;
        }
    } else {
        $error_msg = mysqli_error($konek);
        mysqli_close($konek);
        header("Location: detail_buku.php?id=" . $buku_id . "&pesan=pinjam_gagal&err=" . urlencode("Prepare failed: " . $error_msg));
        exit;
    }

} else {
    header("Location: index.php"); 
    exit;
}
?>