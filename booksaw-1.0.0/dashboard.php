<?php
session_start();
include "konek.php"; 

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized"); 
    
      exit;
}


$query_buku = "SELECT buku_id, judul, pengarang, kategori 
               FROM buku 
               ORDER BY buku_id DESC LIMIT 5";
$result_buku = mysqli_query($konek, $query_buku);


$query_pinjam = "SELECT p.pinjam_id, u.nama AS nama_peminjam, b.judul AS judul_buku, 
                        p.tanggal_pinjam, p.status_buku
                 FROM peminjaman p
                 JOIN user u ON p.user_id = u.user_id
                 JOIN buku b ON p.buku_id = b.buku_id
                 ORDER BY p.tanggal_pinjam DESC LIMIT 5";
$result_pinjam = mysqli_query($konek, $query_pinjam);


$query_user = "SELECT user_id, nama, role, username 
               FROM user 
               ORDER BY user_id DESC LIMIT 5";
$result_user = mysqli_query($konek, $query_user);



?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard</title>
  <link rel="shortcut icon" type="image/png" href="assets/images/logos/logo.png" />
  <link rel="stylesheet" href="assets/css/styles.min.css" />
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
          
          <div class="col-lg-12 d-flex align-items-stretch">
            <div class="card w-100" style="cursor: pointer;" onclick="window.location.href='buku.php';">
              <div class="card-body p-4">
                <h5 class="card-title fw-semibold mb-4">Daftar Buku (5 Terbaru)</h5>
                <div class="table-responsive">
                  <table class="table text-nowrap mb-0 align-middle">
                    <thead class="text-dark fs-4">
                      <tr>
                        <th class="border-bottom-0"><h6 class="fw-semibold mb-0">ID</h6></th>
                        <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Judul</h6></th>
                        <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Pengarang</h6></th>
                        <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Kategori</h6></th>
                        <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Files</h6></th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      if ($result_buku && mysqli_num_rows($result_buku) > 0) {
                          while($data = mysqli_fetch_assoc($result_buku)) {
                      ?>
                      <tr>
                        <td class="border-bottom-0"><h6 class="fw-semibold mb-0"><?php echo htmlspecialchars($data['buku_id']); ?></h6></td>
                        <td class="border-bottom-0"><h6 class="fw-semibold mb-1"><?php echo htmlspecialchars($data['judul']); ?></h6></td>
                        <td class="border-bottom-0"><p class="mb-0 fw-normal"><?php echo htmlspecialchars($data['pengarang']); ?></p></td>
                        <td class="border-bottom-0"><span class="badge bg-secondary rounded-3 fw-semibold"><?php echo htmlspecialchars($data['kategori']); ?></span></td>
                        <td class="border-bottom-0"><h6 class="fw-semibold mb-0 fs-4">...</h6></td>
                      </tr> 
                      <?php
                          } 
                      } else {
                      ?>
                      <tr><td colspan="5" class="text-center border-bottom-0">Belum ada data buku.</td></tr>
                      <?php
                      } 
                      ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>


          </div>




        <div class="col-lg-12 d-flex align-items-stretch">
          <div class="card w-100" style="cursor: pointer;" onclick="window.location.href='peminjaman.php';">
            <div class="card-body p-4">
              <h5 class="card-title fw-semibold mb-4">Daftar Peminjaman (5 Terbaru)</h5>
              <div class="table-responsive">
                <table class="table text-nowrap mb-0 align-middle">
                  <thead class="text-dark fs-4">
                    <tr>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">ID Pinjam</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Peminjam</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Judul Buku</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Tgl. Pinjam</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Status</h6></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    if ($result_pinjam && mysqli_num_rows($result_pinjam) > 0) {
                        while($data = mysqli_fetch_assoc($result_pinjam)) {
                            
                            $tgl_pinjam = date('d M Y', strtotime($data['tanggal_pinjam']));
                            $status = htmlspecialchars($data['status_buku']);
                            $badge_color = 'bg-secondary';
                            if ($status == 'Dipinjam') $badge_color = 'bg-warning';
                            elseif ($status == 'Dikembalikan') $badge_color = 'bg-success';
                            elseif ($status == 'Terlambat') $badge_color = 'bg-danger';
                    ?>
                    <tr>
                      <td class="border-bottom-0"><h6 class="fw-semibold mb-0"><?php echo htmlspecialchars($data['pinjam_id']); ?></h6></td>
                      <td class="border-bottom-0"><h6 class="fw-semibold mb-1"><?php echo htmlspecialchars($data['nama_peminjam']); ?></h6></td>
                      <td class="border-bottom-0"><p class="mb-0 fw-normal"><?php echo htmlspecialchars($data['judul_buku']); ?></p></td>
                      <td class="border-bottom-0"><p class="mb-0 fw-normal"><?php echo $tgl_pinjam; ?></p></td>
                      <td class="border-bottom-0"><span class="badge <?php echo $badge_color; ?> rounded-3 fw-semibold"><?php echo $status; ?></span></td>
                    </tr>
                    <?php
                        } 
                    } else {
                    ?>
                    <tr><td colspan="5" class="text-center border-bottom-0">Belum ada data peminjaman.</td></tr>
                    <?php
                    } 
                    ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>


        <div class="col-lg-12 d-flex align-items-stretch">
          <div class="card w-100" style="cursor: pointer;" onclick="window.location.href='user.php';">
            <div class="card-body p-4">
              <h5 class="card-title fw-semibold mb-4">Daftar User (5 Terbaru)</h5>
              <div class="table-responsive">
                <table class="table text-nowrap mb-0 align-middle">
                  <thead class="text-dark fs-4">
                    <tr>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">ID</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Nama</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Role</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Username</h6></th>
                      <th class="border-bottom-0"><h6 class="fw-semibold mb-0">Data</h6></th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php
                    if ($result_user && mysqli_num_rows($result_user) > 0) {
                        while($data = mysqli_fetch_assoc($result_user)) {
                            
                            $badge_color = $data['role'] == 'admin' ? 'bg-primary' : 'bg-secondary';
                    ?>
                    <tr>
                      <td class="border-bottom-0"><h6 class="fw-semibold mb-0"><?php echo htmlspecialchars($data['user_id']); ?></h6></td>
                      <td class="border-bottom-0"><h6 class="fw-semibold mb-1"><?php echo htmlspecialchars($data['nama']); ?></h6></td>
                      <td class="border-bottom-0"><span class="badge <?php echo $badge_color; ?> rounded-3 fw-semibold"><?php echo htmlspecialchars($data['role']); ?></span></td>
                      <td class="border-bottom-0"><p class="mb-0 fw-normal"><?php echo htmlspecialchars($data['username']); ?></p></td>
                      <td class="border-bottom-0"><h6 class="fw-semibold mb-0 fs-4">...</h6></td>
                    </tr>
                    <?php
                        } 
                    } else {
                    ?>
                    <tr><td colspan="5" class="text-center border-bottom-0">Belum ada data user.</td></tr>
                    <?php
                    } 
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
  
  <?php
  mysqli_close($konek);
  ?>
  
  <script src="assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assetsjs/sidebarmenu.js"></script>
  <script src="assets/js/app.min.js"></script>
  <script src="assets/libs/apexcharts/dist/apexcharts.min.js"></script>
  <script src="assets/libs/simplebar/dist/simplebar.js"></script>
  <script src="assets/js/dashboard.js"></script>
</body>

</html>