<?php
session_start();
include "konek.php"; 

// --- Autentikasi Admin ---
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized"); 
    exit;
}
// --- Akhir Autentikasi ---

// Fungsi createSafeFolderName (Tetap sama)
function createSafeFolderName($judul) {
    $safeName = strtolower($judul);
    $safeName = preg_replace('/[^a-z0-9]+/', '_', $safeName);
    $safeName = trim($safeName, '_');
    if (strlen($safeName) > 50) { $safeName = substr($safeName, 0, 50); }
    if (empty($safeName)) { $safeName = 'buku_' . time(); }
    return $safeName;
}

// Cek jika form telah di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Ambil data dari form
    $judulBuku    = trim(htmlspecialchars($_POST['judul_buku'])); // Trim spasi
    $pengarang    = htmlspecialchars($_POST['pengarang']);
    $penerbit     = htmlspecialchars($_POST['penerbit']);
    $tahunTerbit  = htmlspecialchars($_POST['tahun_terbit']);
    $sinopsis     = htmlspecialchars($_POST['sinopsis']);
    $kategori     = htmlspecialchars($_POST['kategori']);

    // --- PENGECEKAN JUDUL BUKU DUPLIKAT ---
    $query_check_judul = "SELECT COUNT(*) FROM buku WHERE judul = ?";
    $stmt_check_judul = mysqli_prepare($konek, $query_check_judul);

    if ($stmt_check_judul) {
        mysqli_stmt_bind_param($stmt_check_judul, "s", $judulBuku);
        mysqli_stmt_execute($stmt_check_judul);
        mysqli_stmt_bind_result($stmt_check_judul, $count_judul);
        mysqli_stmt_fetch($stmt_check_judul);
        mysqli_stmt_close($stmt_check_judul); // Tutup statement check

        if ($count_judul > 0) {
            // Jika count > 0, judul sudah ada
            echo "<script>alert('Judul buku sudah ada di database. Silakan gunakan judul lain atau edit buku yang sudah ada.');history.back();</script>";
            exit; // Hentikan eksekusi
        }
        // Jika count == 0, lanjutkan
    } else {
        // Gagal prepare statement check
        echo "Gagal melakukan pengecekan judul buku: " . mysqli_error($konek);
        exit;
    }
    // --- AKHIR PENGECEKAN JUDUL ---


    // --- Logika Folder & Upload (Hanya jika judul unik) ---
    $safeFolderName = createSafeFolderName($judulBuku);
    $folderTujuan = "../img/buku/" . $safeFolderName . "/";

    if (!is_dir($folderTujuan)) {
        mkdir($folderTujuan, 0777, true);
    }

    $dbPathSampul = null; 
    $dbPathPDF = null;    

    // Proses Upload Gambar Sampul (Tetap sama)
    if (isset($_FILES['gambar_sampul']) && $_FILES['gambar_sampul']['error'] === UPLOAD_ERR_OK) {
        $tmpFileSampul = $_FILES['gambar_sampul']['tmp_name'];
        $mimeTypeSampul = mime_content_type($tmpFileSampul);
        $allowedTypesSampul = ['image/jpeg'=>'.jpg', 'image/png'=>'.png', 'image/webp'=>'.webp'];
        if (!array_key_exists($mimeTypeSampul, $allowedTypesSampul)) {
            echo "<script>alert('Tipe file sampul tidak didukung.');history.back();</script>"; exit;
        }
        $extSampul = $allowedTypesSampul[$mimeTypeSampul];
        $namaFileSampul = "sampul_" . time() . '_' . rand(100,999) . $extSampul; // Tambah random kecil
        $pathSimpanSampul = $folderTujuan . $namaFileSampul;
        if (move_uploaded_file($tmpFileSampul, $pathSimpanSampul)) {
            $dbPathSampul = $safeFolderName . "/" . $namaFileSampul;
        } else { echo "Gagal mengupload gambar sampul."; exit; }
    }

    // Proses Upload File PDF (Tetap sama)
    if (isset($_FILES['pdf_buku']) && $_FILES['pdf_buku']['error'] === UPLOAD_ERR_OK) {
        $tmpFilePDF = $_FILES['pdf_buku']['tmp_name'];
        $mimeTypePDF = mime_content_type($tmpFilePDF);
        $allowedTypesPDF = ['application/pdf'=>'.pdf'];
        if (!array_key_exists($mimeTypePDF, $allowedTypesPDF)) {
            echo "<script>alert('Tipe file buku tidak didukung. Hanya PDF.');history.back();</script>"; exit;
        }
        $extPDF = $allowedTypesPDF[$mimeTypePDF];
        $namaFilePDF = "buku_" . time() . '_' . rand(100,999) . $extPDF; // Tambah random kecil
        $pathSimpanPDF = $folderTujuan . $namaFilePDF;
        if (move_uploaded_file($tmpFilePDF, $pathSimpanPDF)) {
            $dbPathPDF = $safeFolderName . "/" . $namaFilePDF;
        } else { echo "Gagal mengupload file PDF."; exit; }
    }
    // --- Akhir Logika Upload ---


    // --- Simpan ke Database (Hanya jika judul unik) ---
    // Menggunakan 'judul' dan 'file_pdf' sesuai koreksi sebelumnya
    $queryInsert = "INSERT INTO buku (judul, pengarang, penerbit, tahun_terbit, sinopsis, kategori, gambar_sampul, file_pdf) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($konek, $queryInsert);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssssssss", 
            $judulBuku, $pengarang, $penerbit, $tahunTerbit, $sinopsis, $kategori, $dbPathSampul, $dbPathPDF
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            mysqli_close($konek);
            header("Location: buku.php?pesan=berhasil_tambah");
            exit;
        } else {
            $db_error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            mysqli_close($konek);
            echo "Gagal menyimpan ke database: " . $db_error;
            exit;
        }
    } else {
        $db_error = mysqli_error($konek);
        mysqli_close($konek);
        echo "Gagal mempersiapkan query: " . $db_error;
        exit;
    }
    // --- Akhir Simpan Database ---

} // Akhir POST handling
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah Buku</title> 
  <link rel="shortcut icon" type="image/png" href="assets/images/logos/logo.png" />
  <link rel="stylesheet" href="assets/css/styles.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>
<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    
    <aside class="left-sidebar">
      <div>
        <div class="brand-logo d-flex align-items-center justify-content-between">
          <a href="dashboard.php" class="text-nowrap logo-img">
            <img src="images/main-logo.png" width="180" alt="" />
          </a>
          <div class="close-btn d-xl-none d-block sidebartoggler cursor-pointer" id="sidebarCollapse">
            <i class="ti ti-x fs-8"></i>
          </div>
        </div>
        <nav class="sidebar-nav scroll-sidebar" data-simplebar="">
          <ul id="sidebarnav">
             <li class="nav-small-cap"><i class="ti ti-dots nav-small-cap-icon fs-4"></i><span class="hide-menu">Home</span></li>
             <li class="sidebar-item"><a class="sidebar-link" href="dashboard.php" aria-expanded="false"><span><i class="ti ti-layout-dashboard"></i></span><span class="hide-menu">Dashboard</span></a></li>
             <li class="sidebar-item"><a class="sidebar-link" href="index.php" aria-expanded="false"><span><i class="ti ti-layout-dashboard"></i></span><span class="hide-menu">Landing Page</span></a></li>
             <li class="nav-small-cap"><i class="ti ti-dots nav-small-cap-icon fs-4"></i><span class="hide-menu">Feature</span></li>
             <li class="sidebar-item"><a class="sidebar-link" href="user.php" aria-expanded="false"><span><i class="ti ti-user"></i></span><span class="hide-menu">Daftar User</span></a></li>
             <li class="sidebar-item"><a class="sidebar-link" href="buku.php" aria-expanded="false"><span><i class="ti ti-book"></i></span><span class="hide-menu">Daftar Buku</span></a></li>
             <li class="sidebar-item"><a class="sidebar-link" href="peminjaman.php" aria-expanded="false"><span><i class="ti ti-article"></i></span><span class="hide-menu">Daftar Peminjaman</span></a></li>
          </ul>
        </nav>
        </div>
    </aside>
    
    <div class="body-wrapper">
      <header class="app-header">
         <nav class="navbar navbar-expand-lg navbar-light">
          <ul class="navbar-nav">
            <li class="nav-item d-block d-xl-none"><a class="nav-link sidebartoggler nav-icon-hover" id="headerCollapse" href="javascript:void(0)"><i class="ti ti-menu-2"></i></a></li>
          </ul>
          <div class="navbar-collapse justify-content-end px-0" id="navbarNav">
            <ul class="navbar-nav flex-row ms-auto align-items-center justify-content-end">
              <li class="nav-item dropdown">
                <a class="nav-link nav-icon-hover" href="javascript:void(0)" id="drop2" data-bs-toggle="dropdown" aria-expanded="false">
                  <img src="assets/images/profile/user-1.jpg" alt="" width="35" height="35" class="rounded-circle">
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-animate-up" aria-labelledby="drop2">
                  <div class="message-body"><a href="logout.php" class="btn btn-outline-primary mx-3 mt-2 d-block">Logout</a></div>
                </div>
              </li>
            </ul>
          </div>
        </nav>
      </header>
      
      <div class="container-fluid">
        <div class="row">
          <div class="col-lg-12 d-flex align-items-stretch">
            <div class="card w-100">
              <div class="card-body p-4">
                
                <h2>Tambah Buku Baru</h2>
                <br>
                
                <form method="post" action="tambah_buku.php" enctype="multipart/form-data">
                  <div class="mb-3">
                    <label class="form-label">Judul Buku</label>
                    <input type="text" name="judul_buku" class="form-control" required>
                  </div>
                  <div class="row">
                    <div class="col-md-6"><div class="mb-3"><label class="form-label">Pengarang</label><input type="text" name="pengarang" class="form-control" required></div></div>
                    <div class="col-md-6"><div class="mb-3"><label class="form-label">Penerbit</label><input type="text" name="penerbit" class="form-control" required></div></div>
                  </div>
                  <div class="row">
                    <div class="col-md-6"><div class="mb-3"><label class="form-label">Tahun Terbit</label><input type="text" name="tahun_terbit" class="form-control" pattern="\d{4}" title="Masukkan 4 digit tahun (contoh: 2024)" required></div></div>
                    <div class="col-md-6"><div class="mb-3"><label class="form-label">Kategori</label><input type="text" name="kategori" class="form-control" required></div></div>
                  </div>
                  <div class="mb-3"><label class="form-label">Sinopsis</label><textarea name="sinopsis" class="form-control" rows="5"></textarea></div>
                  <div class="mb-3"><label class="form-label">Upload Gambar Sampul (JPG, PNG, WEBP)</label><input type="file" name="gambar_sampul" class="form-control" accept="image/jpeg, image/png, image/webp"></div>
                  <div class="mb-3"><label class="form-label">Upload File Buku (PDF)</label><input type="file" name="pdf_buku" class="form-control" accept="application/pdf"></div>
                  <button type="submit" class="btn btn-primary">Simpan Buku</button>
                  <a href="buku.php" class="btn btn-secondary">Batal</a>
                </form>

              </div>
            </div>
          </div>
        </div>

        <div class="py-6 px-6 text-center">
          <p class="mb-0 fs-4">Design and Developed by Muhammad Wijaya</p>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/sidebarmenu.js"></script>
  <script src="assets/js/app.min.js"></script>
  <script src="assets/libs/apexcharts/dist/apexcharts.min.js"></script>
  <script src="assets/libs/simplebar/dist/simplebar.js"></script>
  <script src="assets/js/dashboard.js"></script>
</body>
</html>