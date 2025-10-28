<?php
session_start();
include 'konek.php'; 

// --- Configuration ---
$pdfBasePath = "../img/buku/"; 

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $buku_id_redirect = isset($_GET['id']) ? '?id='.(int)$_GET['id'] : '';
    header("Location: login.php?pesan=harus_login&redirect=baca_buku.php".$buku_id_redirect);
    exit;
}

// 2. Get and validate book ID from URL
if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header("Location: index.php?pesan=invalid_book_id"); 
    exit;
}
$buku_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user_id'];

// 3. Check if the user is currently borrowing this specific book
$is_borrowing = false;
$query_check_borrowing = "SELECT 1 FROM peminjaman 
                          WHERE user_id = ? AND buku_id = ? AND status_buku = 'Dipinjam' 
                          LIMIT 1";
$stmt_check = mysqli_prepare($konek, $query_check_borrowing);

if ($stmt_check) {
    mysqli_stmt_bind_param($stmt_check, "ii", $user_id, $buku_id);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check); 
    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        $is_borrowing = true;
    }
    mysqli_stmt_close($stmt_check);
} else {
    mysqli_close($konek);
    die("Error checking borrowing status."); 
}

// 4. If the user is borrowing, fetch the PDF filename and display
if ($is_borrowing) {
    $pdf_filename = null;
    $book_title = "Buku"; 

    $query_get_pdf = "SELECT judul, file_pdf FROM buku WHERE buku_id = ?";
    $stmt_get_pdf = mysqli_prepare($konek, $query_get_pdf);

    if ($stmt_get_pdf) {
        mysqli_stmt_bind_param($stmt_get_pdf, "i", $buku_id);
        mysqli_stmt_execute($stmt_get_pdf);
        mysqli_stmt_bind_result($stmt_get_pdf, $fetched_title, $fetched_pdf);
        if (mysqli_stmt_fetch($stmt_get_pdf)) {
            $pdf_filename = $fetched_pdf;
            $book_title = $fetched_title;
        }
        mysqli_stmt_close($stmt_get_pdf);
        mysqli_close($konek); 

        if ($pdf_filename) {
            $fullPdfPath = $pdfBasePath . $pdf_filename;
            if (file_exists($fullPdfPath)) {
                ?>
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <link rel="shortcut icon" type="image/png" href="assets/images/logos/logo.png" />
                    <title>Baca: <?php echo htmlspecialchars($book_title); ?></title>
                    <style>
                        body, html { margin: 0; padding: 0; height: 100%; overflow: hidden; }
                        embed { width: 100%; height: 100%; }
                    </style>
                </head>
                <body>
                    <embed src="<?php echo htmlspecialchars($fullPdfPath); ?>" type="application/pdf">
                    
                    <p style="text-align: center; padding-top: 20px;">
                        Jika PDF tidak tampil, Anda bisa <a href="<?php echo htmlspecialchars($fullPdfPath); ?>" target="_blank">membukanya di tab baru</a>.
                    </p>
                </body>
                </html>
                <?php
                exit; 

            } else {
                mysqli_close($konek); 
                die("Error: File PDF untuk buku ini tidak ditemukan di server.");
            }
        } else {
            mysqli_close($konek); 
            die("Error: Data file PDF untuk buku ini tidak ditemukan.");
        }
    } else {
        mysqli_close($konek);
        die("Error mengambil data PDF buku.");
    }
} else {
    mysqli_close($konek); 
    header("Location: detail_buku.php?id=" . $buku_id . "&pesan=harus_pinjam_dulu");
    exit;
}
?>