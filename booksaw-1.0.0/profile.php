<?php
session_start();
include 'konek.php'; 


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?pesan=harus_login&redirect=profile.php");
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

$user_data = null;
$query_user = "SELECT nama, username, email, foto FROM user WHERE user_id = ?";
$stmt_user = mysqli_prepare($konek, $query_user);

if ($stmt_user) {
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    mysqli_stmt_execute($stmt_user);
    $result_user = mysqli_stmt_get_result($stmt_user);
    $user_data = mysqli_fetch_assoc($result_user);
    mysqli_stmt_close($stmt_user);
} else {
    echo "Gagal mengambil data profil: " . mysqli_error($konek);
}


if (!$user_data) {
    echo "Data pengguna tidak ditemukan.";
    exit;
}

// Path gambar profil
$profilePicPath = "../img/user/" . htmlspecialchars($user_data['foto']); 
if (empty($user_data['foto']) || !file_exists($profilePicPath)) {
    $profilePicPath = 'images/default.png'; 
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Profil Saya - E-Perpus</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" type="text/css" href="css/normalize.css">
    <link rel="stylesheet" type="text/css" href="icomoon/icomoon.css">
    <link rel="stylesheet" type="text/css" href="css/vendor.css">
    <link rel="stylesheet" type="text/css" href="style.css">
    <style>
        .profile-picture {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%; 
            border: 3px solid #eee;
        }
        .profile-info dt {
            font-weight: bold;
            color: #555;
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
                                <li class="menu-item"><a href="index.php">Home</a></li>
                                <li class="menu-item"><a href="index.php#featured-books" class="nav-link">Featured</a></li>
                                <li class="menu-item"><a href="index.php#popular-books" class="nav-link">Popular</a></li>
                                <li class="menu-item">
                                    <?php if (isset($_SESSION['login']) && $_SESSION['login'] === true): ?>
                                        <a href="#" class="user-account active"> <i class="icon icon-user"></i>
                                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                                        </a>
                                        <ul class="submenu">
                                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                                <li><a href="dashboard.php">Admin Page</a></li>
                                            <?php endif; ?>
                                            <li><a href="profile.php">Profile</a></li>
                                            <li><a href="logout.php">Logout</a></li>
                                        </ul>
                                    <?php else: ?>
                                        <a href="login.php" class="user-account">
                                            <i class="icon icon-user"></i><span>Guest</span>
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
                                        <a href="#" class="search-button search-toggle" data-selector="#header-wrap"><i class="icon icon-search"></i></a>
                                        <form role="search" method="get" class="search-box" action="cari_buku.php">
                                            <input class="search-field text search-input" placeholder="Cari Buku..." type="search" name="keyword">
                                        </form>
                                    </div>
                                </div></li>
                            </ul>
                            <div class="hamburger"><span class="bar"></span><span class="bar"></span><span class="bar"></span></div>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </header>
    </div><section class="profile-section py-5 my-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                 <div class="section-header align-center mb-5">
                    <h2 class="section-title">Profil Saya</h2>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">
                        <img src="<?php echo $profilePicPath; ?>" alt="Foto Profil" class="profile-picture mb-4 mx-auto d-block">

                        <dl class="row profile-info text-start">
                            <dt class="col-sm-4">Nama Lengkap</dt>
                            <dd class="col-sm-8"><?php echo htmlspecialchars($user_data['nama']); ?></dd>

                            <dt class="col-sm-4">Username</dt>
                            <dd class="col-sm-8"><?php echo htmlspecialchars($user_data['username']); ?></dd>

                            <dt class="col-sm-4">Email</dt>
                            <dd class="col-sm-8"><?php echo htmlspecialchars($user_data['email']); ?></dd>
                        </dl>

                        <hr>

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
                                <li class="menu-item"><a href="profile.php">Profil Saya</a></li>
                                <li class="menu-item"><a href="daftar_pinjaman_user.php">Daftar Pinjaman</a></li>
                                <li class="menu-item"><a href="logout.php">Logout</a></li> <?php else: ?>
                                <li class="menu-item"><a href="login.php">Login</a></li>
                                <li class="menu-item"><a href="register.php">Register</a></li> <?php endif; ?>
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