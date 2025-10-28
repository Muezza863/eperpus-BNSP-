<?php
session_start();
include 'konek.php'; 


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?pesan=harus_login&redirect=daftar_pinjaman_user.php");
    exit;
}
$user_id = (int)$_SESSION['user_id'];

// --- Hitung Jumlah Pinjaman Aktif (untuk Header) ---
$borrow_count = 0;

$query_count = "SELECT COUNT(*) as count FROM peminjaman WHERE user_id = ? AND status_buku = 'Dipinjam'";
$stmt_count = mysqli_prepare($konek, $query_count);
if ($stmt_count) {
     mysqli_stmt_bind_param($stmt_count, "i", $user_id);
     mysqli_stmt_execute($stmt_count);
     mysqli_stmt_bind_result($stmt_count, $borrow_count);
     mysqli_stmt_fetch($stmt_count);
     mysqli_stmt_close($stmt_count);
}
$borrow_count = (int)$borrow_count;
// --- Akhir Hitung Jumlah ---

$pinjaman = [];
$query_pinjaman = "SELECT p.pinjam_id, p.tanggal_pinjam, p.tanggal_kembali, p.status_buku,
                          b.buku_id, b.judul, b.pengarang, b.gambar_sampul, b.file_pdf,
                          u.ulasan_id -- Cek apakah sudah ada ulasan untuk pinjaman ini
                   FROM peminjaman p
                   JOIN buku b ON p.buku_id = b.buku_id
                   LEFT JOIN ulasan u ON p.pinjam_id = u.pinjam_id -- LEFT JOIN untuk cek ulasan
                   WHERE p.user_id = ?
                   ORDER BY p.tanggal_pinjam DESC";
$stmt_pinjaman = mysqli_prepare($konek, $query_pinjaman);

if ($stmt_pinjaman) {
    mysqli_stmt_bind_param($stmt_pinjaman, "i", $user_id);
    mysqli_stmt_execute($stmt_pinjaman);
    $result_pinjaman = mysqli_stmt_get_result($stmt_pinjaman);
    while ($row = mysqli_fetch_assoc($result_pinjaman)) {
        $pinjaman[] = $row;
    }
    mysqli_stmt_close($stmt_pinjaman);
} else {
    echo "Gagal mengambil data peminjaman: " . mysqli_error($konek);
}

$basePathSampul = "../img/buku/";
$basePathPDF = "../img/buku/";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Daftar Pinjaman Saya - E-Perpus</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" type="text/css" href="css/normalize.css">
    <link rel="shortcut icon" type="image/png" href="assets/images/logos/logo.png" />
    <link rel="stylesheet" type="text/css" href="icomoon/icomoon.css">
    <link rel="stylesheet" type="text/css" href="css/vendor.css">
    <link rel="stylesheet" type="text/css" href="style.css">
    <style>
        .pinjaman-cover-card {
            width: 80px; 
            height: 120px; 
            object-fit: cover; 
            flex-shrink: 0; /* Agar gambar tidak menyusut */
        }
    </style>
</head>
<body>

<div id="header-wrap">
    <header id="header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-2">
                    <div class="main-logo">
                        <a href="index.php"><img src="images/main-logo.png" alt="logo"></a>
                    </div>
                </div>
                <div class="col-md-10">
                    <nav id="navbar">
                        <div class="main-menu stellarnav">
                            <ul class="menu-list">
                                <li class="menu-item"><a href="index.php" class="nav-link">Home</a></li>
                                <li class="menu-item"><a href="index.php" class="nav-link">Featured</a></li>
                                <li class="menu-item"><a href="index.php" class="nav-link">Popular</a></li>
                                <li class="menu-item">
                                    <?php if (isset($_SESSION['login']) && $_SESSION['login'] === true): ?>
                                        <a href="profile.php" class="user-account"><i class="icon icon-user"></i><span><?php echo htmlspecialchars($_SESSION['username']); ?></span></a>
                                    <?php else: ?>
                                        <a href="login.php" class="user-account"><i class="icon icon-user"></i><span>Guest</span></a>
                                    <?php endif; ?>
                                </li>
                                <li class="menu-item">
                                    <a href="daftar_pinjaman_user.php" class="cart active">
                                        <i class="icon icon-notes"></i><span>Pinjaman:(<?php echo $borrow_count; ?>)</span>
                                    </a>
                                </li>
                                <li class="menu-item"><div class="action-menu">
                                    <div class="search-bar">
                                        <a href="#" class="search-button search-toggle" data-selector="#header-wrap"><i class="icon icon-search"></i></a>
                                        <form role="search" method="get" class="search-box" action="cari_buku.php">
                                            <input class="search-field text search-input" placeholder="Cari Buku..." type="search" name="keyword">
                                        </form>
                                    </div>
                                </div></li>
                            </ul>
                            <div class="hamburger">
                                <span class="bar"></span><span class="bar"></span><span class="bar"></span>
                            </div>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </header>
</div><section class="daftar-pinjaman-section py-5 my-5">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="section-header align-center mb-5">
                    <h2 class="section-title">Daftar Pinjaman Saya</h2>
                    <p>Berikut adalah riwayat peminjaman buku Anda.</p>
                </div>

                <?php
                 if (isset($_GET['pesan'])) {
                     $pesan = $_GET['pesan'];
                     $alert_type = 'info';
                     $message = '';
                     if ($pesan == 'kembali_sukses') { $alert_type = 'success'; $message = 'Buku berhasil dikembalikan.'; }
                     elseif ($pesan == 'kembali_gagal') { $alert_type = 'danger'; $message = 'Gagal mengembalikan buku. Silakan coba lagi.'; }
                     elseif ($pesan == 'ulasan_sukses') { $alert_type = 'success'; $message = 'Ulasan berhasil ditambahkan.'; }
                     elseif ($pesan == 'update_ulasan_sukses') { $alert_type = 'success'; $message = 'Ulasan berhasil diperbarui.'; }

                     if ($message) {
                         echo '<div class="alert alert-'.$alert_type.' alert-dismissible fade show" role="alert">
                                 '.$message.'
                                 <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                               </div>';
                     }
                 }
                 ?>

                <?php if (!empty($pinjaman)): ?>
                    <?php foreach ($pinjaman as $item): ?>
                        <?php
                            $imgPath = $basePathSampul . htmlspecialchars($item['gambar_sampul']);
                            if (empty($item['gambar_sampul']) || !file_exists($imgPath)) { $imgPath = 'images/default-book.png'; }
                            $pdfPath = $basePathPDF . htmlspecialchars($item['file_pdf']);
                            $pdfAvailable = !empty($item['file_pdf']) && file_exists($pdfPath);
                            $tgl_pinjam_formatted = date('d M Y', strtotime($item['tanggal_pinjam']));
                            $tgl_kembali_db = $item['tanggal_kembali'];
                            $tgl_kembali_formatted = $tgl_kembali_db ? date('d M Y', strtotime($tgl_kembali_db)) : 'Belum Ditentukan';
                            $sudah_diulas = $item['ulasan_id'] !== null;
                            $status = htmlspecialchars($item['status_buku']);
                            $badge_color = 'bg-secondary';
                            if ($status == 'Dipinjam') $badge_color = 'bg-warning text-dark';
                            elseif ($status == 'Dikembalikan') $badge_color = 'bg-success';
                            elseif ($status == 'Terlambat') $badge_color = 'bg-danger';
                        ?>
                        <div class="card mb-3 shadow-sm">
                            <div class="card-body">
                                <div class="row g-3 align-items-center">
                                    <div class="col-auto">
                                        <img src="<?php echo $imgPath; ?>" alt="Cover <?php echo htmlspecialchars($item['judul']); ?>" class="pinjaman-cover-card rounded">
                                    </div>
                                    <div class="col">
                                        <h5 class="card-title mb-1"><?php echo htmlspecialchars($item['judul']); ?></h5>
                                        <p class="card-text mb-1 text-muted"><small>oleh <?php echo htmlspecialchars($item['pengarang']); ?></small></p>
                                        <p class="card-text mb-1">
                                            <small>Dipinjam: <?php echo $tgl_pinjam_formatted; ?></small> |
                                            <small>Jatuh Tempo: <?php echo $tgl_kembali_formatted; ?></small>
                                        </p>
                                        <p class="card-text mb-0">
                                            Status: <span class="badge <?php echo $badge_color; ?>"><?php echo $status; ?></span>
                                        </p>
                                    </div>
                                    <div class="col-md-auto text-md-end mt-3 mt-md-0">
                                         <?php if ($item['status_buku'] == 'Dipinjam'): ?>
                                             <?php if ($pdfAvailable): ?>
                                                 <a href="baca_buku.php?id=<?php echo $item['buku_id']; ?>" target="_blank" class="btn btn-sm btn-success mb-1 d-block d-md-inline-block">
                                                     <i class="bi bi-book-fill"></i> Baca
                                                 </a>
                                             <?php endif; ?>
                                             <form action="proses_kembalikan.php" method="POST" class="d-inline">
                                                 <input type="hidden" name="buku_id" value="<?php echo $item['buku_id']; ?>">
                                                 <button type="submit" class="btn btn-sm btn-warning d-block d-md-inline-block mt-1 mt-md-0">
                                                     <i class="bi bi-arrow-return-left"></i> Kembalikan
                                                 </button>
                                             </form>
                                         <?php elseif ($item['status_buku'] == 'Dikembalikan' && !$sudah_diulas): ?>
                                             <a href="detail_buku.php?id=<?php echo $item['buku_id']; ?>#review-form" class="btn btn-sm btn-info d-block d-md-inline-block">
                                                 <i class="bi bi-star-fill"></i> Beri Ulasan
                                             </a>
                                         <?php elseif ($item['status_buku'] == 'Dikembalikan' && $sudah_diulas): ?>
                                              <a href="detail_buku.php?id=<?php echo $item['buku_id']; ?>#review-form" class="btn btn-sm btn-outline-info d-block d-md-inline-block">
                                                 <i class="bi bi-pencil-square"></i> Edit Ulasan
                                             </a>
                                         <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center">Anda belum pernah meminjam buku.</p>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>

<?php mysqli_close($konek); ?>

<script src="js/jquery-1.11.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/plugins.js"></script>
<script src="js/script.js"></script>

</body>
</html>