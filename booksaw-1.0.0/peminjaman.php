<?php
session_start();
include "konek.php"; 

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized"); 
    
      exit;
}

$query = "SELECT p.pinjam_id, u.nama AS nama_peminjam, b.judul AS judul_buku, 
                 p.tanggal_pinjam, p.tanggal_kembali, p.status_buku
          FROM peminjaman p
          JOIN user u ON p.user_id = u.user_id
          JOIN buku b ON p.buku_id = b.buku_id
          ORDER BY p.tanggal_pinjam DESC";

$result = mysqli_query($konek, $query);

if (!$result) {
    die("Query gagal: " . mysqli_error($konek));
}



?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Peminjaman</title>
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
          <a href="./index.php" class="text-nowrap logo-img">
            <img src="images/main-logo.png" width="180" alt="" />
          </a>
          <div class="close-btn d-xl-none d-block sidebartoggler cursor-pointer" id="sidebarCollapse">
            <i class="ti ti-x fs-8"></i>
          </div>
        </div>
        <nav class="sidebar-nav scroll-sidebar" data-simplebar="">
          <ul id="sidebarnav">
            <li class="nav-small-cap">
              <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
              <span class="hide-menu">Home</span>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="dashboard.php" aria-expanded="false">
                <span>
                  <i class="ti ti-layout-dashboard"></i>
                </span>
                <span class="hide-menu">Dashboard</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="index.php" aria-expanded="false">
                <span>
                  <i class="ti ti-layout-dashboard"></i>
                </span>
                <span class="hide-menu">Landing Page</span>
              </a>
            </li>
            <li class="nav-small-cap">
              <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
              <span class="hide-menu">Feature</span>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="user.php" aria-expanded="false">
                <span>
                  <i class="ti ti-user"></i>
                </span>
                <span class="hide-menu">Daftar User</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="buku.php" aria-expanded="false">
                <span>
                  <i class="ti ti-book"></i>
                </span>
                <span class="hide-menu">Daftar Buku</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="peminjaman.php" aria-expanded="false">
                <span>
                  <i class="ti ti-article"></i>
                </span>
                <span class="hide-menu">Daftar Peminjaman</span>
              </a>
            </li>
            
          </ul>
        </nav>
        </div>
      </aside>
    <div class="body-wrapper">
      <header class="app-header">
        <nav class="navbar navbar-expand-lg navbar-light">
          <ul class="navbar-nav">
            <li class="nav-item d-block d-xl-none">
              <a class="nav-link sidebartoggler nav-icon-hover" id="headerCollapse" href="javascript:void(0)">
                <i class="ti ti-menu-2"></i>
              </a>
            </li>

          </ul>
          <div class="navbar-collapse justify-content-end px-0" id="navbarNav">
            <ul class="navbar-nav flex-row ms-auto align-items-center justify-content-end">
              <li class="nav-item dropdown">
                <a class="nav-link nav-icon-hover" href="javascript:void(0)" id="drop2" data-bs-toggle="dropdown"
                  aria-expanded="false">
                  <img src="assets/images/profile/user-1.jpg" alt="" width="35" height="35" class="rounded-circle">
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-animate-up" aria-labelledby="drop2">
                  <div class="message-body">
                    <a href="logout.php" class="btn btn-outline-primary mx-3 mt-2 d-block">Logout</a>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </nav>
      </header>
      <div class="container-fluid">
        <div class="row">
          
          <div div class="col-lg-12 d-flex align-items-stretch">
            <div class="card w-100">
              <div class="card-body p-4">
                <div class="row mb-4">
                  <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title fw-semibold mb-0">Daftar Peminjaman</h5>
                    </div>
                  
                </div>
                <div class="table-responsive">
                  <table class="table text-nowrap mb-0 align-middle">
                    <thead class="text-dark fs-4">
                      <tr>
                        <th class="border-bottom-0">
                          <h6 class="fw-semibold mb-0">ID Pinjam</h6>
                        </th>
                        <th class="border-bottom-0">
                          <h6 class="fw-semibold mb-0">Nama Peminjam</h6>
                        </th>
                        <th class="border-bottom-0">
                          <h6 class="fw-semibold mb-0">Judul Buku</h6>
                        </th>
                        <th class="border-bottom-0">
                          <h6 class="fw-semibold mb-0">Tgl. Pinjam</h6>
                        </th>
                        <th class="border-bottom-0">
                          <h6 class="fw-semibold mb-0">Tgl. Kembali</h6>
                        </th>
                        <th class="border-bottom-0">
                          <h6 class="fw-semibold mb-0">Status</h6>
                        </th>
                      </tr>
                    </thead>
                    
                    <tbody>
                      <?php
                      if (mysqli_num_rows($result) > 0) {
                          while ($data = mysqli_fetch_assoc($result)) {
                              $tgl_pinjam = date('d M Y', strtotime($data['tanggal_pinjam']));
                              // Cek jika tanggal kembali tidak NULL sebelum format
                              $tgl_kembali = !empty($data['tanggal_kembali']) ? date('d M Y', strtotime($data['tanggal_kembali'])) : '-';

                              // Tentukan warna badge berdasarkan status
                              $status = htmlspecialchars($data['status_buku']);
                              $badge_color = 'bg-secondary'; // Default
                              if ($status == 'Dipinjam') {
                                  $badge_color = 'bg-warning';
                              } elseif ($status == 'Dikembalikan') {
                                  $badge_color = 'bg-success';
                              } elseif ($status == 'Terlambat') {
                                  $badge_color = 'bg-danger';
                              }
                      ?>
                      <tr>
                        <td class="border-bottom-0"><h6 class="fw-semibold mb-0"><?php echo htmlspecialchars($data['pinjam_id']); ?></h6></td>
                        <td class="border-bottom-0">
                            <h6 class="fw-semibold mb-1"><?php echo htmlspecialchars($data['nama_peminjam']); ?></h6>                    
                        </td>
                        <td class="border-bottom-0">
                          <p class="mb-0 fw-normal"><?php echo htmlspecialchars($data['judul_buku']); ?></p>
                        </td>
                        <td class="border-bottom-0">
                          <p class="mb-0 fw-normal"><?php echo $tgl_pinjam; ?></p>
                        </td>
                        <td class="border-bottom-0">
                          <p class="mb-0 fw-normal"><?php echo $tgl_kembali; ?></p>
                        </td>
                        <td class="border-bottom-0">
                          <span class="badge <?php echo $badge_color; ?> rounded-3 fw-semibold"><?php echo $status; ?></span>
                        </td>
                      </tr> 
                      <?php
                          } 
                      } else {
                      ?>
                      <tr>
                        <td colspan="6" class="border-bottom-0 text-center">
                          <h6 class="fw-semibold mb-0">Belum ada data peminjaman.</h6>
                        </td>
                      </tr>
                      <?php
                      } 
                      mysqli_close($konek); 
                      ?>
                    </tbody>
                  </table>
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
  <script src="assets.js/sidebarmenu.js"></script>
  <script src="assets/js/app.min.js"></script>
  <script src="assets/libs/apexcharts/dist/apexcharts.min.js"></script>
  <script src="assets/libs/simplebar/dist/simplebar.js"></script>
  <script src="assets/js/dashboard.js"></script>
</body>

</html>