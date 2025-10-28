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
    $tanggal_sekarang = date('Y-m-d H:i:s'); 

    $pinjam_id = null;
    $query_cari_pinjam = "SELECT pinjam_id FROM peminjaman 
                          WHERE user_id = ? AND buku_id = ? AND status_buku = 'Dipinjam' 
                          LIMIT 1";
    $stmt_cari = mysqli_prepare($konek, $query_cari_pinjam);

    if ($stmt_cari) {
        mysqli_stmt_bind_param($stmt_cari, "ii", $user_id, $buku_id);
        mysqli_stmt_execute($stmt_cari);
        mysqli_stmt_bind_result($stmt_cari, $found_pinjam_id);
        if (mysqli_stmt_fetch($stmt_cari)) {
            $pinjam_id = $found_pinjam_id; 
        }
        mysqli_stmt_close($stmt_cari);
    } else {
        $error_msg = mysqli_error($konek);
        mysqli_close($konek);
        header("Location: detail_buku.php?id=" . $buku_id . "&pesan=kembali_gagal&err=" . urlencode("Prepare failed (find): " . $error_msg));
        exit;
    }


    if ($pinjam_id !== null) {
        $query_update = "UPDATE peminjaman 
                         SET status_buku = 'Dikembalikan', tanggal_kembali = ? 
                         WHERE pinjam_id = ?";
        $stmt_update = mysqli_prepare($konek, $query_update);

        if ($stmt_update) {
            $status_baru = 'Dikembalikan'; 
            mysqli_stmt_bind_param($stmt_update, "si", $tanggal_sekarang, $pinjam_id);

            if (mysqli_stmt_execute($stmt_update)) {
                mysqli_stmt_close($stmt_update);
                mysqli_close($konek);
                header("Location: detail_buku.php?id=" . $buku_id . "&pesan=kembali_sukses");
                exit;
            } else {
                
                $error_msg = mysqli_stmt_error($stmt_update);
                mysqli_stmt_close($stmt_update);
                mysqli_close($konek);
                header("Location: detail_buku.php?id=" . $buku_id . "&pesan=kembali_gagal&err=" . urlencode($error_msg));
                exit;
            }
        } else {
            
            $error_msg = mysqli_error($konek);
            mysqli_close($konek);
            header("Location: detail_buku.php?id=" . $buku_id . "&pesan=kembali_gagal&err=" . urlencode("Prepare failed (update): " . $error_msg));
            exit;
        }
    } else {
        
        mysqli_close($konek);
        header("Location: detail_buku.php?id=" . $buku_id . "&pesan=tidak_meminjam");
        exit;
    }

} else {
    header("Location: index.php"); 
    exit;
}
?>