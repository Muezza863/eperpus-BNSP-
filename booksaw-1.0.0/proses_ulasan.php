<?php
session_start();
include 'konek.php'; 


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?pesan=harus_login"); 
    exit;
}


if ($_SERVER["REQUEST_METHOD"] == "POST" 
    && isset($_POST['pinjam_id']) 
    && isset($_POST['rating']) 
    && isset($_POST['teks_ulasan'])) {

    $pinjam_id = (int)$_POST['pinjam_id'];
    $rating = (int)$_POST['rating'];
    $teks_ulasan = trim($_POST['teks_ulasan']); 
    $user_id = (int)$_SESSION['user_id'];
    $tanggal_sekarang = date('Y-m-d H:i:s'); 

    
    if (empty($teks_ulasan)) {
        $buku_id = null;
        $q_get_buku = "SELECT buku_id FROM peminjaman WHERE pinjam_id = ? LIMIT 1";
        $s_get_buku = mysqli_prepare($konek, $q_get_buku);
        mysqli_stmt_bind_param($s_get_buku, "i", $pinjam_id);
        mysqli_stmt_execute($s_get_buku);
        mysqli_stmt_bind_result($s_get_buku, $b_id);
        if(mysqli_stmt_fetch($s_get_buku)) $buku_id = $b_id;
        mysqli_stmt_close($s_get_buku);
        
        $redirect_url = $buku_id ? "detail_buku.php?id=" . $buku_id : "index.php";
        header("Location: " . $redirect_url . "&pesan=ulasan_kosong");
        exit;
    }
    if ($rating < 1 || $rating > 5) {
         $buku_id = null; 
         $q_get_buku = "SELECT buku_id FROM peminjaman WHERE pinjam_id = ? LIMIT 1";
         $s_get_buku = mysqli_prepare($konek, $q_get_buku);
         mysqli_stmt_bind_param($s_get_buku, "i", $pinjam_id);
         mysqli_stmt_execute($s_get_buku);
         mysqli_stmt_bind_result($s_get_buku, $b_id);
         if(mysqli_stmt_fetch($s_get_buku)) $buku_id = $b_id;
         mysqli_stmt_close($s_get_buku);
         
         $redirect_url = $buku_id ? "detail_buku.php?id=" . $buku_id : "index.php";
         header("Location: " . $redirect_url . "&pesan=rating_invalid");
         exit;
    }

    
    $buku_id = null; 
    $valid_for_review = false;
    $query_validate = "SELECT p.buku_id 
                       FROM peminjaman p
                       LEFT JOIN ulasan u ON p.pinjam_id = u.pinjam_id
                       WHERE p.pinjam_id = ? 
                         AND p.user_id = ? 
                         AND p.status_buku = 'Dikembalikan' 
                         AND u.ulasan_id IS NULL 
                       LIMIT 1";
    $stmt_validate = mysqli_prepare($konek, $query_validate);

    if ($stmt_validate) {
        mysqli_stmt_bind_param($stmt_validate, "ii", $pinjam_id, $user_id);
        mysqli_stmt_execute($stmt_validate);
        mysqli_stmt_bind_result($stmt_validate, $fetched_buku_id);
        if (mysqli_stmt_fetch($stmt_validate)) {
            $valid_for_review = true;
            $buku_id = $fetched_buku_id; 
        }
        mysqli_stmt_close($stmt_validate);
    } else {
        mysqli_close($konek);
        header("Location: detail_buku.php?id=" . ($buku_id ?? '') . "&pesan=db_error"); 
        exit;
    }


    if ($valid_for_review && $buku_id !== null) {
        
        
        $query_insert = "INSERT INTO ulasan (pinjam_id, rating, teks_ulasan, tanggal_dibuat, tanggal_diupdate) 
                         VALUES (?, ?, ?, ?, ?)"; 
        $stmt_insert = mysqli_prepare($konek, $query_insert);

        if ($stmt_insert) {
            // Bind $tanggal_sekarang ke kedua kolom tanggal (dibuat dan diupdate)
            // Tipe data bind_param menjadi "iisss" 
            mysqli_stmt_bind_param($stmt_insert, "iisss", 
                $pinjam_id, 
                $rating, 
                $teks_ulasan, 
                $tanggal_sekarang, // Untuk tanggal_dibuat
                $tanggal_sekarang  // Untuk tanggal_diupdate
            );

            if (mysqli_stmt_execute($stmt_insert)) {
                mysqli_stmt_close($stmt_insert);
                mysqli_close($konek);
                header("Location: detail_buku.php?id=" . $buku_id . "&pesan=ulasan_sukses");
                exit;
            } else {
                $error_msg = mysqli_stmt_error($stmt_insert);
                mysqli_stmt_close($stmt_insert);
                mysqli_close($konek);
                header("Location: detail_buku.php?id=" . $buku_id . "&pesan=ulasan_gagal&err=" . urlencode($error_msg));
                exit;
            }
        } else {
            $error_msg = mysqli_error($konek);
            mysqli_close($konek);
            header("Location: detail_buku.php?id=" . $buku_id . "&pesan=ulasan_gagal&err=" . urlencode("Prepare failed: " . $error_msg));
            exit;
        }
    } else {
        mysqli_close($konek);
        if (!$buku_id) {
             $q_get_buku = "SELECT buku_id FROM peminjaman WHERE pinjam_id = ? LIMIT 1";
             $s_get_buku = mysqli_prepare($konek, $q_get_buku);
             mysqli_stmt_bind_param($s_get_buku, "i", $pinjam_id);
             mysqli_stmt_execute($s_get_buku);
             mysqli_stmt_bind_result($s_get_buku, $b_id);
             if(mysqli_stmt_fetch($s_get_buku)) $buku_id = $b_id;
             mysqli_stmt_close($s_get_buku);
        }
        $redirect_url = $buku_id ? "detail_buku.php?id=" . $buku_id : "index.php";
        header("Location: " . $redirect_url . "&pesan=ulasan_invalid");
        exit;
    }

} else {
    header("Location: index.php"); 
    exit;
}
?>