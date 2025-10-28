<?php
session_start();
include "konek.php"; 

// --- Autentikasi Admin ---
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized");
    exit;
}
// --- Akhir Autentikasi ---

if (isset($_GET['buku_id']) && filter_var($_GET['buku_id'], FILTER_VALIDATE_INT)) {
    $buku_id_to_delete = (int)$_GET['buku_id'];

    $sampul_path_db = null;
    $pdf_path_db = null;
    $folder_buku = null; 

    $query_get_files = "SELECT gambar_sampul, file_pdf FROM buku WHERE buku_id = ?";
    $stmt_get_files = mysqli_prepare($konek, $query_get_files);

    if ($stmt_get_files) {
        mysqli_stmt_bind_param($stmt_get_files, "i", $buku_id_to_delete);
        mysqli_stmt_execute($stmt_get_files);
        mysqli_stmt_bind_result($stmt_get_files, $sampul_path_db, $pdf_path_db);
        mysqli_stmt_fetch($stmt_get_files);
        mysqli_stmt_close($stmt_get_files);


        if (!empty($sampul_path_db)) {
            $folder_buku = dirname($sampul_path_db); 
        } elseif (!empty($pdf_path_db)) {
            $folder_buku = dirname($pdf_path_db);
        }

    } else {
        error_log("Gagal prepare query get files buku_id: " . $buku_id_to_delete . " - " . mysqli_error($konek));
    }


    $query_delete = "DELETE FROM buku WHERE buku_id = ?";
    $stmt_delete = mysqli_prepare($konek, $query_delete);

    if ($stmt_delete) {
        mysqli_stmt_bind_param($stmt_delete, "i", $buku_id_to_delete);

        if (mysqli_stmt_execute($stmt_delete)) {
            $rows_affected = mysqli_stmt_affected_rows($stmt_delete); 
            mysqli_stmt_close($stmt_delete);

            if ($rows_affected > 0) {
                 $baseFolderServer = "../img/buku/"; 


                 if (!empty($sampul_path_db)) {
                     $fullPathSampul = $baseFolderServer . $sampul_path_db;
                     if (file_exists($fullPathSampul)) {
                         unlink($fullPathSampul);
                     }
                 }

                 
                 if (!empty($pdf_path_db)) {
                     $fullPathPDF = $baseFolderServer . $pdf_path_db;
                     if (file_exists($fullPathPDF)) {
                         unlink($fullPathPDF);
                     }
                 }

                 if (!empty($folder_buku) && $folder_buku !== '.') { 
                     $fullFolderPath = $baseFolderServer . $folder_buku;
                     if (is_dir($fullFolderPath) && count(scandir($fullFolderPath)) == 2) { // . dan ..
                         rmdir($fullFolderPath); 
                     }
                 }

                 mysqli_close($konek);
                 header("Location: buku.php?pesan=berhasil_hapus");
                 exit;
            } else {
                 mysqli_close($konek);
                 header("Location: buku.php?pesan=hapus_gagal_id_tidak_ditemukan");
                 exit;
            }

        } else {
            $error_msg = mysqli_stmt_error($stmt_delete);
            mysqli_stmt_close($stmt_delete);
            mysqli_close($konek);
            header("Location: buku.php?pesan=hapus_gagal&err=" . urlencode($error_msg));
            exit;
        }
    } else {
        $error_msg = mysqli_error($konek);
        mysqli_close($konek);
        header("Location: buku.php?pesan=hapus_gagal&err=" . urlencode("Prepare failed: " . $error_msg));
        exit;
    }

} else {
    header("Location: buku.php?pesan=invalid_id");
    exit;
}
?>