<?php
session_start();
include 'konek.php'; 

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    header("Location: index.php"); 
    exit;
}
$buku_id = (int)$_GET['id'];
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;


$query_buku = "SELECT buku_id, judul, pengarang, penerbit, tahun_terbit, sinopsis, kategori, gambar_sampul, file_pdf 
               FROM buku 
               WHERE buku_id = ?";
$stmt_buku = mysqli_prepare($konek, $query_buku);
mysqli_stmt_bind_param($stmt_buku, "i", $buku_id);
mysqli_stmt_execute($stmt_buku);
$result_buku = mysqli_stmt_get_result($stmt_buku);
$book = mysqli_fetch_assoc($result_buku);
mysqli_stmt_close($stmt_buku);

if (!$book) {
    echo "Buku tidak ditemukan.";
    exit;
}


$basePathSampul = "../img/buku/"; 
$basePathPDF = "../img/buku/"; 


$status_pinjam_saat_ini = null; 
if ($user_id) {
    $query_cek_pinjam = "SELECT 1 FROM peminjaman 
                         WHERE user_id = ? AND buku_id = ? AND status_buku = 'Dipinjam' LIMIT 1";
    $stmt_cek_pinjam = mysqli_prepare($konek, $query_cek_pinjam);
    mysqli_stmt_bind_param($stmt_cek_pinjam, "ii", $user_id, $buku_id);
    mysqli_stmt_execute($stmt_cek_pinjam);
    if (mysqli_stmt_fetch($stmt_cek_pinjam)) { // cek apakah ada baris
        $status_pinjam_saat_ini = 'Dipinjam';
    }
    mysqli_stmt_close($stmt_cek_pinjam);
}


$average_rating = 0;
$total_reviews = 0;
$reviews = [];
$existing_review_data = null; 
$pinjam_id_for_new_review = null; 


$query_avg_rating = "SELECT AVG(u.rating) as avg_rating, COUNT(u.ulasan_id) as total 
                     FROM ulasan u
                     JOIN peminjaman p ON u.pinjam_id = p.pinjam_id
                     WHERE p.buku_id = ?";
$stmt_avg = mysqli_prepare($konek, $query_avg_rating);
mysqli_stmt_bind_param($stmt_avg, "i", $buku_id);
mysqli_stmt_execute($stmt_avg);
$result_avg = mysqli_stmt_get_result($stmt_avg);
$rating_data = mysqli_fetch_assoc($result_avg);
mysqli_stmt_close($stmt_avg);

if ($rating_data && $rating_data['total'] > 0) {
    $average_rating = round($rating_data['avg_rating'], 1);
    $total_reviews = $rating_data['total'];
}


$query_reviews = "SELECT u.rating, u.teks_ulasan, u.tanggal_dibuat, usr.nama 
                  FROM ulasan u
                  JOIN peminjaman p ON u.pinjam_id = p.pinjam_id
                  JOIN user usr ON p.user_id = usr.user_id 
                  WHERE p.buku_id = ? 
                  ORDER BY u.tanggal_dibuat DESC LIMIT 10";
$stmt_reviews = mysqli_prepare($konek, $query_reviews);
mysqli_stmt_bind_param($stmt_reviews, "i", $buku_id);
mysqli_stmt_execute($stmt_reviews);
$result_reviews = mysqli_stmt_get_result($stmt_reviews);
while ($review = mysqli_fetch_assoc($result_reviews)) {
    $reviews[] = $review;
}
mysqli_stmt_close($stmt_reviews);


if ($user_id) {
    $query_cek_user_review = "SELECT u.ulasan_id, u.rating, u.teks_ulasan 
                              FROM ulasan u
                              JOIN peminjaman p ON u.pinjam_id = p.pinjam_id
                              WHERE p.user_id = ? AND p.buku_id = ? 
                              ORDER BY u.tanggal_dibuat DESC 
                              LIMIT 1";
    $stmt_cek_user_review = mysqli_prepare($konek, $query_cek_user_review);
    mysqli_stmt_bind_param($stmt_cek_user_review, "ii", $user_id, $buku_id);
    mysqli_stmt_execute($stmt_cek_user_review);
    $result_cek_user_review = mysqli_stmt_get_result($stmt_cek_user_review);
    $existing_review_data = mysqli_fetch_assoc($result_cek_user_review); 
    mysqli_stmt_close($stmt_cek_user_review);


    if (!$existing_review_data) {
        $query_find_reviewable_loan = "SELECT p.pinjam_id 
                                       FROM peminjaman p
                                       LEFT JOIN ulasan u ON p.pinjam_id = u.pinjam_id
                                       WHERE p.user_id = ? 
                                         AND p.buku_id = ? 
                                         AND p.status_buku = 'Dikembalikan' 
                                         AND u.ulasan_id IS NULL 
                                       ORDER BY p.tanggal_kembali DESC 
                                       LIMIT 1";
        $stmt_find_loan = mysqli_prepare($konek, $query_find_reviewable_loan);
        mysqli_stmt_bind_param($stmt_find_loan, "ii", $user_id, $buku_id);
        mysqli_stmt_execute($stmt_find_loan);
        $result_find_loan = mysqli_stmt_get_result($stmt_find_loan);
        $reviewable_loan = mysqli_fetch_assoc($result_find_loan);
        if ($reviewable_loan) {
            $pinjam_id_for_new_review = $reviewable_loan['pinjam_id'];
        }
        mysqli_stmt_close($stmt_find_loan);
    }
}



$imgPath = $basePathSampul . htmlspecialchars($book['gambar_sampul']);
if (empty($book['gambar_sampul']) || !file_exists($imgPath)) {
    $imgPath = 'images/default-book.png';
}


$pdfPath = $basePathPDF . htmlspecialchars($book['file_pdf']);
$pdfAvailable = !empty($book['file_pdf']) && file_exists($pdfPath);


// --- Hitung Jumlah Pinjaman Aktif (untuk Header) ---
$borrow_count = 0; // Default jika user belum login
if (isset($_SESSION['user_id'])) { 
    $count_user_id = (int)$_SESSION['user_id'];
    $query_count = "SELECT COUNT(*) as count FROM peminjaman WHERE user_id = ? AND status_buku = 'Dipinjam'";
    $stmt_count = mysqli_prepare($konek, $query_count);
    if ($stmt_count) {
         mysqli_stmt_bind_param($stmt_count, "i", $count_user_id);
         mysqli_stmt_execute($stmt_count);
         mysqli_stmt_bind_result($stmt_count, $borrow_count);
         mysqli_stmt_fetch($stmt_count);
         mysqli_stmt_close($stmt_count);
    }
    $borrow_count = (int)$borrow_count; 
}
// --- Akhir Hitung Jumlah ---

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Detail Buku: <?php echo htmlspecialchars($book['judul']); ?> - E-Perpus</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="image/png" href="assets/images/logos/logo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" type="text/css" href="css/normalize.css">
    <link rel="stylesheet" type="text/css" href="icomoon/icomoon.css">
    <link rel="stylesheet" type="text/css" href="css/vendor.css">
    <link rel="stylesheet" type="text/css" href="style.css">
    <style>
        .rating-stars span { color: #ffc107; }
        .rating-stars .bi-star { color: #e4e5e9; }
        .review-form label { font-weight: bold; }
        .review-card { border: 1px solid #eee; margin-bottom: 1rem; border-radius: 0.5rem;}
        .review-card-body { padding: 1rem; }
        .review-card-footer { background-color: #f8f9fa; padding: 0.5rem 1rem; font-size: 0.9em; color: #6c757d; }
        /* Style untuk radio button rating */
        .rating-input input[type="radio"] { display: none; }
        .rating-input label { font-size: 1.5rem; color: #e4e5e9; cursor: pointer; }
        .rating-input input[type="radio"]:checked ~ label { color: #ffc107; }
        .rating-input label:hover,
        .rating-input label:hover ~ label { color: #ffc107; } 
        /* Balik urutan label agar hover berfungsi dari kanan ke kiri */
        .rating-input { display: inline-block; direction: rtl; }
        .rating-input label { display: inline-block; padding: 0 0.1em; }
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
                                    <li class="menu-item active"><a href="index.php">Home</a></li>

                                    <li class="menu-item"><a href="#featured-books" class="nav-link">Featured</a></li>
                                    <li class="menu-item"><a href="#popular-books" class="nav-link">Popular</a></li>
                                    
                                    <li class="menu-item">
                                        <?php if (isset($_SESSION['login']) && $_SESSION['login'] === true): ?>
                                            <a href="profile.php" class="user-account"> <i class="icon icon-user"></i>
                                                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                                            </a>
                                            <ul>
                                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                                <li><a href="dashboard.php">Admin Page</a></li>
                                                <?php endif; ?>
                                                <li><a href="profile.php">Profile</a></li> 
                                                <li><a href="logout.php">Logout</a></li> 
                                            </ul>
                                            <?php else: ?>
                                            <a href="login.php" class="user-account"> <i class="icon icon-user"></i>
                                                <span>Guest</span>
                                            </a>
                                        <?php endif; ?>
                                    </li>
                                    <li class="menu-item">
    <a href="daftar_pinjaman_user.php" class="cart <?php echo (basename($_SERVER['PHP_SELF']) == 'daftar_pinjaman_user.php') ? 'active' : ''; ?>"> 
        <i class="icon icon-notes"></i><span>Pinjaman:(<?php echo $borrow_count; ?>)</span>
    </a>
</li>
                                    <li class="menu-item"><div class="action-menu">
                                        <div class="search-bar">
                                            <a href="#" class="search-button search-toggle" data-selector="#header-wrap">
                                                <i class="icon icon-search"></i>
                                            </a>
                                            <form role="search" method="get" class="search-box" action="cari_buku.php"> <input class="search-field text search-input" placeholder="Cari Buku..."
                                                    type="search" name="keyword"> </form>
                                        </div>
                                    </div></li>
                                </ul>

                                <div class="hamburger">
                                    <span class="bar"></span>
                                    <span class="bar"></span>
                                    <span class="bar"></span>
                                </div>

                            </div>
                        </nav>
                    </div>

                </div>
            </div>
        </header>
</div><section class="book-detail-section py-5 my-5">
   </section>

    <section class="book-detail-section py-5 my-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <img src="<?php echo $imgPath; ?>" alt="Sampul <?php echo htmlspecialchars($book['judul']); ?>" class="img-fluid rounded shadow-sm mb-3">
                    
                    <?php if (!$user_id): ?>
                        <a href="login.php?redirect=detail_buku.php?id=<?php echo $buku_id; ?>" class="btn btn-primary w-100 mb-2">Login untuk Meminjam</a>
                    <?php elseif ($status_pinjam_saat_ini === 'Dipinjam'): ?>
                        <?php if ($pdfAvailable): ?>
                            <a href="baca_buku.php?id=<?php echo $buku_id; ?>" target="_blank" class="btn btn-success w-100 mb-2"><i class="bi bi-book-fill"></i> Baca Sekarang</a>
                             <form action="proses_kembalikan.php" method="POST" style="display:inline;">
                                 <input type="hidden" name="buku_id" value="<?php echo $buku_id; ?>">
                                 <button type="submit" class="btn btn-warning w-100">Kembalikan Buku</button>
                             </form>
                        <?php else: ?>
                            <button class="btn btn-secondary w-100 mb-2" disabled>File Tidak Tersedia</button>
                        <?php endif; ?>
                    <?php else: ?>
                         <?php if ($pdfAvailable): ?>
                            <form action="proses_pinjam.php" method="POST">
                                <input type="hidden" name="buku_id" value="<?php echo $buku_id; ?>">
                                <button type="submit" class="btn btn-primary w-100 mb-2"><i class="bi bi-journal-arrow-down"></i> Pinjam Buku Ini</button>
                            </form>
                         <?php else: ?>
                            <button class="btn btn-secondary w-100 mb-2" disabled>Tidak Tersedia untuk Dipinjam</button>
                         <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="col-md-8">
                    <h1><?php echo htmlspecialchars($book['judul']); ?></h1>
                    <p class="lead mb-1">oleh <?php echo htmlspecialchars($book['pengarang']); ?></p>
                    <div class="mb-3">
                        <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($book['kategori']); ?></span>
                         <span class="rating-stars">
                             <?php 
                             for ($i = 1; $i <= 5; $i++): 
                                 if ($i <= floor($average_rating)): ?> <i class="bi bi-star-fill"></i>
                             <?php elseif ($i - 0.5 <= $average_rating): ?> <i class="bi bi-star-half"></i> 
                             <?php else: ?> <i class="bi bi-star"></i>
                             <?php endif; endfor; ?>
                         </span>
                         <span class="ms-1">(<?php echo $average_rating; ?>/5 dari <?php echo $total_reviews; ?> ulasan)</span>
                    </div>

                    <table class="table table-sm table-borderless mb-4">
                        <tbody>
                            <tr><th scope="row" style="width: 120px;">Penerbit</th><td>: <?php echo htmlspecialchars($book['penerbit']); ?></td></tr>
                            <tr><th scope="row">Tahun Terbit</th><td>: <?php echo htmlspecialchars($book['tahun_terbit']); ?></td></tr>
                        </tbody>
                    </table>

                    <h5>Sinopsis</h5>
                    <div class="sinopsis-text bg-light p-3 rounded border mb-4" style="white-space: pre-wrap; max-height: 250px; overflow-y: auto;">
                        <?php echo !empty($book['sinopsis']) ? nl2br(htmlspecialchars($book['sinopsis'])) : "<p class='text-muted'><i>Sinopsis tidak tersedia.</i></p>"; ?>
                    </div>
                     <hr>

                    <div class="reviews-section mt-5">
                        <h4 class="mb-3">Ulasan Pengguna (<?php echo $total_reviews; ?>)</h4>

                        <?php if ($user_id): ?>
                            <?php if ($existing_review_data): // Jika user sudah pernah review buku ini ?>
                                <div class="review-form card mb-4 border-info">
                                   <div class="card-body">
                                        <h5 class="card-title mb-3 text-info"><i class="bi bi-pencil-square"></i> Edit Ulasan Anda</h5>
                                        <form action="proses_update_ulasan.php" method="POST">
                                            <input type="hidden" name="ulasan_id" value="<?php echo $existing_review_data['ulasan_id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label d-block">Rating Anda:</label>
                                                <div class="rating-input">
                                                    <input type="radio" id="edit-star5" name="rating" value="5" <?php echo ($existing_review_data['rating'] == 5) ? 'checked' : ''; ?> required><label for="edit-star5" title="5 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="edit-star4" name="rating" value="4" <?php echo ($existing_review_data['rating'] == 4) ? 'checked' : ''; ?>><label for="edit-star4" title="4 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="edit-star3" name="rating" value="3" <?php echo ($existing_review_data['rating'] == 3) ? 'checked' : ''; ?>><label for="edit-star3" title="3 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="edit-star2" name="rating" value="2" <?php echo ($existing_review_data['rating'] == 2) ? 'checked' : ''; ?>><label for="edit-star2" title="2 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="edit-star1" name="rating" value="1" <?php echo ($existing_review_data['rating'] == 1) ? 'checked' : ''; ?>><label for="edit-star1" title="1 star"><i class="bi bi-star-fill"></i></label>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label for="edit_komentar" class="form-label">Ulasan Anda:</label>
                                                <textarea class="form-control" id="edit_komentar" name="teks_ulasan" rows="3" required><?php echo htmlspecialchars($existing_review_data['teks_ulasan']); ?></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-info">Update Ulasan</button>
                                        </form>
                                   </div>
                                </div>
                            <?php elseif ($pinjam_id_for_new_review): // Jika user BELUM review & ADA pinjaman yg bisa direview ?>
                                <div class="review-form card mb-4 border-primary">
                                   <div class="card-body">
                                        <h5 class="card-title mb-3 text-primary"><i class="bi bi-plus-circle"></i> Tulis Ulasan Anda</h5>
                                        <form action="proses_ulasan.php" method="POST">
                                            <input type="hidden" name="pinjam_id" value="<?php echo $pinjam_id_for_new_review; ?>">
                                            <div class="mb-3">
                                                <label class="form-label d-block">Rating Anda:</label>
                                                <div class="rating-input">
                                                    <input type="radio" id="add-star5" name="rating" value="5" required><label for="add-star5" title="5 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="add-star4" name="rating" value="4"><label for="add-star4" title="4 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="add-star3" name="rating" value="3"><label for="add-star3" title="3 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="add-star2" name="rating" value="2"><label for="add-star2" title="2 stars"><i class="bi bi-star-fill"></i></label>
                                                    <input type="radio" id="add-star1" name="rating" value="1"><label for="add-star1" title="1 star"><i class="bi bi-star-fill"></i></label>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label for="add_komentar" class="form-label">Ulasan Anda:</label>
                                                <textarea class="form-control" id="add_komentar" name="teks_ulasan" rows="3" required></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-primary">Kirim Ulasan</button>
                                        </form>
                                   </div>
                                </div>
                            <?php else: // User login tapi tidak bisa review (belum pinjam/kembalikan, atau sedang pinjam) ?>
                                <div class="alert alert-secondary">Pinjam dan kembalikan buku ini untuk dapat memberikan ulasan.</div>
                            <?php endif; ?>
                        <?php else: // User belum login ?>
                            <div class="alert alert-warning">Silakan <a href="login.php?redirect=detail_buku.php?id=<?php echo $buku_id; ?>">login</a> untuk memberi ulasan.</div>
                        <?php endif; ?>
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $review): ?>
                            <div class="review-card">
                               <div class="review-card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($review['nama']); ?></h6>
                                        <span class="rating-stars">
                                            <?php for ($i = 1; $i <= 5; $i++) { echo $i <= $review['rating'] ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; } ?>
                                        </span>
                                    </div>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['teks_ulasan'])); ?></p>
                               </div>
                               <div class="review-card-footer">
                                    <?php echo date('d M Y H:i', strtotime($review['tanggal_dibuat'])); ?>
                               </div>
                            </div>
                            <?php endforeach; ?>
                        <?php elseif ($total_reviews == 0): ?>
                            <p>Belum ada ulasan untuk buku ini.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer id="footer">
        <div class="container">
            <div class="row">

                <div class="col-md-4">
                    <div class="footer-item">
                        <div class="company-brand">
                            <img src="images/main-logo.png" alt="logo" class="footer-logo">
                            <p>E-Perpus adalah platform perpustakaan digital yang menyediakan akses mudah ke berbagai koleksi buku untuk mendukung literasi masyarakat.</p> </div>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="footer-menu">
                        <h5>Tentang Kami</h5>
                        <ul class="menu-list">
                            <li class="menu-item"><a href="#">Visi & Misi</a></li>
                            <li class="menu-item"><a href="#">Artikel</a></li>
                            <li class="menu-item"><a href="#">Ketentuan Layanan</a></li>
                            <li class="menu-item"><a href="#">Donasi</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="footer-menu">
                        <h5>Jelajahi</h5>
                        <ul class="menu-list">
                            <li class="menu-item"><a href="index.php">Home</a></li>
                            <li class="menu-item"><a href="koleksi.php">Koleksi Buku</a></li>
                            <li class="menu-item"><a href="#">Kategori</a></li>
                            <li class="menu-item"><a href="#">Pencarian Lanjut</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="footer-menu">
                        <h5>Akun Saya</h5>
                        <ul class="menu-list">
                             <?php if (isset($_SESSION['login']) && $_SESSION['login'] === true): ?>
                                <li class="menu-item"><a href="profil.php">Profil Saya</a></li>
                                <li class="menu-item"><a href="daftar_pinjaman_user.php">Daftar Pinjaman</a></li>
                                <li class="menu-item"><a href="logout.php">Logout</a></li> <?php else: ?>
                                <li class="menu-item"><a href="login.php">Login</a></li> 
                                <?php endif; ?> 
                        </ul>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="footer-menu">
                        <h5>Bantuan</h5>
                        <ul class="menu-list">
                            <li class="menu-item"><a href="#">Pusat Bantuan</a></li>
                            <li class="menu-item"><a href="#">Laporkan Masalah</a></li>
                            <li class="menu-item"><a href="#">Kontak Kami</a></li>
                        </ul>
                    </div>
                </div>

            </div>
            </div>
    </footer>

    <?php mysqli_close($konek); ?>

    <script src="js/jquery-1.11.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/plugins.js"></script>
    <script src="js/script.js"></script>

</body>
</html>