<?php
session_start(); 
include 'konek.php'; 

// --- Query untuk mengambil data buku ---
$query_buku = "SELECT buku_id, judul, pengarang, gambar_sampul 
               FROM buku 
               ORDER BY buku_id DESC"; 
$result_buku = mysqli_query($konek, $query_buku);


$basePathSampul = "../img/buku/"; 


$books_data = [];
if ($result_buku) {
    while ($row = mysqli_fetch_assoc($result_buku)) {
        $books_data[] = $row;
    }
}


$featured_books = array_slice($books_data, 0, 4); // Ambil 4 pertama untuk featured
$popular_books = $books_data; 

// --- Hitung Jumlah Pinjaman Aktif (untuk Header) ---
$borrow_count = 0; 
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
    <title>E - Perpus</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="author" content="">
    <meta name="keywords" content="">
    <meta name="description" content="">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-4bw+/aepP/YC94hEpVNVgiZdgIC5+VKNBQNGCHeKRQN+PtmoHDEXuppvnDJzQIu9" crossorigin="anonymous">
    <link rel="shortcut icon" type="image/png" href="assets/images/logos/logo.png" />
    <link rel="stylesheet" type="text/css" href="css/normalize.css">
    <link rel="stylesheet" type="text/css" href="icomoon/icomoon.css">
    <link rel="stylesheet" type="text/css" href="css/vendor.css">
    <link rel="stylesheet" type="text/css" href="style.css">

</head>

<body data-bs-spy="scroll" data-bs-target="#header" tabindex="0">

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
    </div><section id="billboard">
         <div class="container">
             <div class="row">
                 <div class="col-md-12">
                     <button class="prev slick-arrow"><i class="icon icon-arrow-left"></i></button>
                     <div class="main-slider pattern-overlay">
                         <div class="slider-item">
                             <div class="banner-content">
                                 <h2 class="banner-title">Selamat Datang di E-Perpus</h2>
                                 <p>Jelajahi koleksi buku digital kami dan pinjam judul favorit Anda kapan saja, di mana saja. Mulailah petualangan literasi Anda hari ini!</p>
                                 <div class="btn-wrap">
                                     <a href="#popular-books" class="btn btn-outline-accent btn-accent-arrow">Lihat Koleksi<i class="icon icon-ns-arrow-right"></i></a>
                                 </div>
                             </div>
                             <img src="images/main-banner1.jpg" alt="banner" class="banner-image">
                         </div>
                         <div class="slider-item">
                             <div class="banner-content">
                                 <h2 class="banner-title">Baca Lebih Banyak, Kapan Saja</h2>
                                 <p>Dengan E-Perpus, akses ke ribuan buku ada di ujung jari Anda. Temukan buku baru, pinjam dengan mudah, dan nikmati membaca tanpa batas.</p>
                                 <div class="btn-wrap">
                                     <a href="#featured-books" class="btn btn-outline-accent btn-accent-arrow">Buku Unggulan<i class="icon icon-ns-arrow-right"></i></a>
                                 </div>
                             </div>
                             <img src="images/main-banner2.jpg" alt="banner" class="banner-image">
                         </div>
                     </div>
                     <button class="next slick-arrow"><i class="icon icon-arrow-right"></i></button>
                 </div>
             </div>
         </div>
     </section>

     <section id="client-holder" data-aos="fade-up">
         <div class="container">
             <div class="row">
                 <div class="inner-content">
                     <div class="logo-wrap">
                         <div class="grid">
                             <a href="#"><img src="images/client-image1.png" alt="client"></a>
                             <a href="#"><img src="images/client-image2.png" alt="client"></a>
                             <a href="#"><img src="images/client-image3.png" alt="client"></a>
                             <a href="#"><img src="images/client-image4.png" alt="client"></a>
                             <a href="#"><img src="images/client-image5.png" alt="client"></a>
                         </div>
                     </div>
                 </div>
             </div>
         </div>
     </section>

    <section id="featured-books" class="py-5 my-5">
        <div class="container">
            <div class="row">
                <div class="col-md-12">

                    <div class="section-header align-center">
                        <div class="title">
                            <span>Beberapa koleksi pilihan</span>
                        </div>
                        <h2 class="section-title">Buku Unggulan</h2>
                    </div>

                    <div class="product-list" data-aos="fade-up">
                        <div class="row">

                            <?php foreach ($featured_books as $book): ?>
                            <?php 
                                $imgPath = $basePathSampul . htmlspecialchars($book['gambar_sampul']);
                                if (empty($book['gambar_sampul']) || !file_exists($imgPath)) {
                                    $imgPath = 'images/client-image5.png'; 
                                }
                            ?>
                            <div class="col-md-3">
                                <div class="product-item">
                                    <figure class="product-style">
                                        <img src="<?php echo $imgPath; ?>" alt="Buku <?php echo htmlspecialchars($book['judul']); ?>" class="product-item" style="height: 350px; object-fit: cover;"> <a href="detail_buku.php?id=<?php echo $book['buku_id']; ?>" class="add-to-cart">Lihat Detail</a>
                                    </figure>
                                    <figcaption>
                                        <h3><?php echo htmlspecialchars($book['judul']); ?></h3>
                                        <span><?php echo htmlspecialchars($book['pengarang']); ?></span>
                                        </figcaption>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($featured_books)): ?>
                                <p class="text-center">Belum ada buku unggulan.</p>
                            <?php endif; ?>

                        </div></div></div></div><div class="row">
                 <div class="col-md-12">
                     <div class="btn-wrap align-right">
                         <a href="koleksi.php" class="btn-accent-arrow">Lihat semua koleksi <i class="icon icon-ns-arrow-right"></i></a>
                     </div>
                 </div>
             </div>
        </div>
    </section>
    <section id="best-selling" class="leaf-pattern-overlay">
         <div class="corner-pattern-overlay"></div>
         <div class="container">
             <div class="row justify-content-center">
                 <div class="col-md-8">
                     <div class="row">
                         <div class="col-md-6">
                             <figure class="products-thumb">
                                 <img src="images/single-image.jpg" alt="book" class="single-image">
                             </figure>
                         </div>
                         <div class="col-md-6">
                             <div class="product-entry">
                                 <h2 class="section-title divider">Buku Rekomendasi</h2>
                                 <div class="products-content">
                                     <div class="author-name">By Timbur Hood</div>
                                     <h3 class="item-title">Birds gonna be happy</h3>
                                     <p>Deskripsi singkat buku rekomendasi...</p>
                                     <div class="btn-wrap">
                                         <a href="detail_buku.php?id=[ID_BUKU_REKOMENDASI]" class="btn-accent-arrow">Lihat Detail <i class="icon icon-ns-arrow-right"></i></a>
                                     </div>
                                 </div>
                             </div>
                         </div>
                     </div>
                 </div>
             </div>
         </div>
     </section>

    <section id="popular-books" class="bookshelf py-5 my-5">
        <div class="container">
            <div class="row">
                <div class="col-md-12">

                    <div class="section-header align-center">
                        <div class="title">
                            <span>Beberapa koleksi populer</span>
                        </div>
                        <h2 class="section-title">Buku Populer</h2>
                    </div>

                    <ul class="tabs">
                        <li data-tab-target="#all-genre" class="active tab">Semua Genre</li>
                        <li data-tab-target="#kategori-1" class="tab">Fiksi</li> <li data-tab-target="#kategori-2" class="tab">Non-Fiksi</li> <li data-tab-target="#kategori-3" class="tab">Sains</li> </ul>

                    <div class="tab-content">
                        <div id="all-genre" data-tab-content class="active">
                            <div class="row">
                                <?php foreach ($popular_books as $book): ?>
                                <?php 
                                    $imgPath = $basePathSampul . htmlspecialchars($book['gambar_sampul']);
                                    if (empty($book['gambar_sampul']) || !file_exists($imgPath)) {
                                        $imgPath = 'images/default-book.png'; 
                                    }
                                ?>
                                <div class="col-md-3">
                                    <div class="product-item">
                                        <figure class="product-style">
                                            <img src="<?php echo $imgPath; ?>" alt="Buku <?php echo htmlspecialchars($book['judul']); ?>" class="product-item" style="height: 350px; object-fit: cover;">
                                            <a href="detail_buku.php?id=<?php echo $book['buku_id']; ?>" class="add-to-cart">Lihat Detail</a>
                                        </figure>
                                        <figcaption>
                                            <h3><?php echo htmlspecialchars($book['judul']); ?></h3>
                                            <span><?php echo htmlspecialchars($book['pengarang']); ?></span>
                                            </figcaption>
                                    </div>
                                </div>
                                <?php endforeach; ?>

                                <?php if (empty($popular_books)): ?>
                                    <p class="text-center">Belum ada buku populer.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div id="kategori-1" data-tab-content><p class="text-center p-5">Konten Fiksi akan tampil di sini...</p></div>
                        <div id="kategori-2" data-tab-content><p class="text-center p-5">Konten Non-Fiksi akan tampil di sini...</p></div>
                        <div id="kategori-3" data-tab-content><p class="text-center p-5">Konten Sains akan tampil di sini...</p></div>
                    </div>

                </div></div>
        </div>
    </section>
    <section id="quotation" class="align-center pb-5 mb-5">
         <div class="inner-content">
             <h2 class="section-title divider">Quote of the day</h2>
             <blockquote data-aos="fade-up">
                 <q>Membaca adalah napas hidup dan jembatan emas ke masa depan.</q> <div class="author-name">Anonim</div>
             </blockquote>
         </div>
     </section>

     <section id="special-offer" class="bookshelf pb-5 mb-5">
         <div class="section-header align-center">
             <div class="title">
                 <span>Informasi Perpustakaan</span>
             </div>
             <h2 class="section-title">Jam Operasional & Kontak</h2>
         </div>
         <div class="container">
             <div class="row">
                 <div class="inner-content">
                     <div class="product-list" data-aos="fade-up">
                         <div class="grid product-grid">
                            <p class="text-center">Senin - Jumat: 08:00 - 16:00 WIB</p>
                            <p class="text-center">Sabtu: 09:00 - 14:00 WIB</p>
                            <p class="text-center">Minggu & Hari Libur: Tutup</p>
                            <p class="text-center">Kontak: (021) 123-4567 | email@eperpus.com</p>
                         </div>
                     </div>
                 </div>
             </div>
         </div>
     </section>


     <section id="latest-blog" class="py-5 my-5">
         <div class="container">
             <div class="row">
                 <div class="col-md-12">
                     <div class="section-header align-center">
                         <div class="title">
                             <span>Baca artikel kami</span>
                         </div>
                         <h2 class="section-title">Artikel Terbaru</h2>
                     </div>
                     <div class="row">
                         <div class="col-md-4">
                             <article class="column" data-aos="fade-up">
                                 <figure>
                                     <a href="#" class="image-hvr-effect">
                                         <img src="images/post-img1.jpg" alt="post" class="post-image">
                                     </a>
                                 </figure>
                                 <div class="post-item">
                                     <div class="meta-date">Oct 28, 2025</div> <h3><a href="#">Manfaat Membaca Buku Setiap Hari</a></h3>
                                     <div class="links-element">
                                         <div class="categories">Tips</div>
                                         <div class="social-links">
                                             <ul>
                                                 <li><a href="#"><i class="icon icon-facebook"></i></a></li>
                                                 <li><a href="#"><i class="icon icon-twitter"></i></a></li>
                                             </ul>
                                         </div>
                                     </div>
                                 </div>
                             </article>
                         </div>
                         <div class="col-md-4">
                              <article class="column" data-aos="fade-up" data-aos-delay="200">
                                 <figure>
                                     <a href="#" class="image-hvr-effect">
                                         <img src="images/post-img2.jpg" alt="post" class="post-image">
                                     </a>
                                 </figure>
                                 <div class="post-item">
                                     <div class="meta-date">Oct 25, 2025</div>
                                     <h3><a href="#">Menumbuhkan Minat Baca pada Anak</a></h3>
                                     <div class="links-element">
                                         <div class="categories">Parenting</div>
                                          <div class="social-links">
                                             <ul>
                                                 <li><a href="#"><i class="icon icon-facebook"></i></a></li>
                                                 <li><a href="#"><i class="icon icon-twitter"></i></a></li>
                                             </ul>
                                         </div>
                                     </div>
                                 </div>
                             </article>
                         </div>
                          <div class="col-md-4">
                              <article class="column" data-aos="fade-up" data-aos-delay="400">
                                 <figure>
                                     <a href="#" class="image-hvr-effect">
                                         <img src="images/post-img3.jpg" alt="post" class="post-image">
                                     </a>
                                 </figure>
                                 <div class="post-item">
                                     <div class="meta-date">Oct 22, 2025</div>
                                     <h3><a href="#">Review Buku Fiksi Terbaru</a></h3>
                                     <div class="links-element">
                                         <div class="categories">Review</div>
                                          <div class="social-links">
                                             <ul>
                                                 <li><a href="#"><i class="icon icon-facebook"></i></a></li>
                                                 <li><a href="#"><i class="icon icon-twitter"></i></a></li>
                                             </ul>
                                         </div>
                                     </div>
                                 </div>
                             </article>
                         </div>
                     </div>
                     <div class="row">
                         <div class="btn-wrap align-center">
                             <a href="#" class="btn btn-outline-accent btn-accent-arrow" tabindex="0">Lihat Semua Artikel<i class="icon icon-ns-arrow-right"></i></a>
                         </div>
                     </div>
                 </div>
             </div>
         </div>
     </section>

     <section id="download-app" class="leaf-pattern-overlay">
         <div class="corner-pattern-overlay"></div>
         <div class="container">
             <div class="row justify-content-center">
                 <div class="col-md-8">
                     <div class="row">
                         <div class="col-md-5">
                             <figure>
                                 <img src="images/device.png" alt="phone" class="single-image">
                             </figure>
                         </div>
                         <div class="col-md-7">
                             <div class="app-info">
                                 <h2 class="section-title divider">Unduh Aplikasi E-Perpus!</h2>
                                 <p>Baca dan pinjam buku favoritmu di mana saja dengan aplikasi mobile E-Perpus. Tersedia di Google Play dan App Store.</p>
                                 <div class="google-app">
                                     <img src="images/google-play.jpg" alt="google play">
                                     <img src="images/app-store.jpg" alt="app store">
                                 </div>
                             </div>
                         </div>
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

    <div id="footer-bottom">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="copyright">
                        <div class="row">
                            <div class="col-md-6">
                                <p>© <?php echo date("Y"); ?> E-Perpus. All rights reserved.</p> </div>
                            <div class="col-md-6">
                                <div class="social-links align-right">
                                    <ul>
                                        <li><a href="#"><i class="icon icon-facebook"></i></a></li>
                                        <li><a href="#"><i class="icon icon-twitter"></i></a></li>
                                        <li><a href="#"><i class="icon icon-youtube-play"></i></a></li>
                                        <li><a href="#"><i class="icon icon-behance-square"></i></a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div></div></div>
        </div>
    </div>

    <?php mysqli_close($konek); ?>

    <script src="js/jquery-1.11.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-HwwvtgBNo3bZJJLYd8oVXjrBZt8cqVSpeBNS5n7C8IVInixGAoxmnlMuBnhbgrkm"
        crossorigin="anonymous"></script>
    <script src="js/plugins.js"></script>
    <script src="js/script.js"></script>

</body>
</html>