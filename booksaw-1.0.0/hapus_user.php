<?php
session_start();
include "konek.php"; 


if (!isset($_SESSION['login']) || $_SESSION['login'] !== true  || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized");
    exit;
}



if (isset($_GET['user_id']) && filter_var($_GET['user_id'], FILTER_VALIDATE_INT)) {
    $user_id_to_delete = (int)$_GET['user_id'];

    
    if (isset($_SESSION['user_id']) && $user_id_to_delete === (int)$_SESSION['user_id']) {
        header("Location: user.php?pesan=hapus_diri_sendiri_gagal");
        exit;
    }

    $foto_filename = null;
    $query_get_foto = "SELECT foto FROM user WHERE user_id = ?";
    $stmt_get_foto = mysqli_prepare($konek, $query_get_foto);

    if ($stmt_get_foto) {
        mysqli_stmt_bind_param($stmt_get_foto, "i", $user_id_to_delete);
        mysqli_stmt_execute($stmt_get_foto);
        mysqli_stmt_bind_result($stmt_get_foto, $foto_filename);
        mysqli_stmt_fetch($stmt_get_foto); 
        mysqli_stmt_close($stmt_get_foto);
    } else {
        
        error_log("Gagal prepare query get foto user_id: " . $user_id_to_delete . " - " . mysqli_error($konek));
        
    }

    
    $query_delete = "DELETE FROM user WHERE user_id = ?";
    $stmt_delete = mysqli_prepare($konek, $query_delete);

    if ($stmt_delete) {
        mysqli_stmt_bind_param($stmt_delete, "i", $user_id_to_delete);

        if (mysqli_stmt_execute($stmt_delete)) {
            
            mysqli_stmt_close($stmt_delete);

            if (!empty($foto_filename)) {
                $folderTujuan = "../img/user/"; 
                $pathFoto = $folderTujuan . $foto_filename;
                if (file_exists($pathFoto)) {
                    unlink($pathFoto); 
                }
            }

            mysqli_close($konek);
            header("Location: user.php?pesan=berhasil_hapus");
            exit;

        } else {
            $error_msg = mysqli_stmt_error($stmt_delete);
            mysqli_stmt_close($stmt_delete);
            mysqli_close($konek);
            header("Location: user.php?pesan=hapus_gagal&err=" . urlencode($error_msg));
            exit;
        }
    } else {
        $error_msg = mysqli_error($konek);
        mysqli_close($konek);
        header("Location: user.php?pesan=hapus_gagal&err=" . urlencode("Prepare failed: " . $error_msg));
        exit;
    }

} else {
    header("Location: user.php?pesan=invalid_id");
    exit;
}
?>