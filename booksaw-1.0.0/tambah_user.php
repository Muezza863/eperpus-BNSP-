<?php
session_start();
include "konek.php"; 

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized"); 
    
      exit;
}

// Cek jika form telah di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $nama     = htmlspecialchars($_POST['nama']);
    $role     = htmlspecialchars($_POST['role']);
    $username = htmlspecialchars($_POST['username']);
    $email    = htmlspecialchars($_POST['email']);
    $password = $_POST['password']; 

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $query_check = "SELECT COUNT(*) FROM user WHERE username = ? OR email = ?";
    $stmt_check = mysqli_prepare($konek, $query_check);
    
    if ($stmt_check) {
        mysqli_stmt_bind_param($stmt_check, "ss", $username, $email);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_bind_result($stmt_check, $count);
        mysqli_stmt_fetch($stmt_check);
        mysqli_stmt_close($stmt_check); // Tutup statement check

        if ($count > 0) {
            // Jika count > 0, berarti username atau email sudah ada
            // Tampilkan pesan error dan hentikan proses
            // (Menggunakan alert seperti gaya sebelumnya, bisa diganti dengan menampilkan $error_message di HTML)
            echo "<script>alert('Username atau Email sudah terdaftar. Silakan gunakan yang lain.');history.back();</script>";
            exit; // Hentikan eksekusi script
        }
        // Jika count == 0, lanjutkan proses di bawah
    } else {
        // Gagal prepare statement check, tampilkan error umum
        echo "Gagal melakukan pengecekan data: " . mysqli_error($konek);
        exit;
    }

    // LOGIKA UPLOAD FOTO 
    $folderTujuan = "../img/user/"; 
    if (!is_dir($folderTujuan)) {
        mkdir($folderTujuan, 0777, true); // Buat folder jika belum ada
    }

    $namaFileBaru = null; 

    
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $tmpFile  = $_FILES['foto']['tmp_name'];
        $mimeType = mime_content_type($tmpFile);

        
        $allowedTypes = [
            'image/jpeg' => '.jpg',
            'image/png'  => '.png',
            'image/webp' => '.webp'
        ];

        if (!array_key_exists($mimeType, $allowedTypes)) {
            echo "<script>alert('Tipe file tidak didukung. Hanya JPG, PNG, atau WEBP.');history.back();</script>";
            exit;
        }

        $ext = $allowedTypes[$mimeType];
        $namaFileBaru = time() . '_' . rand(1000, 9999) . $ext; // 
        $pathSimpan = $folderTujuan . $namaFileBaru;

        if (!move_uploaded_file($tmpFile, $pathSimpan)) {
            echo "Gagal mengupload foto.";
            exit;
        }
    }
    // AKHIR LOGIKA UPLOAD FOTO 


    // PROSES SIMPAN KE DATABASE
    $queryInsert = "INSERT INTO user (nama, role, username, email, password, foto) 
                    VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($konek, $queryInsert);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssssss", 
            $nama, 
            $role, 
            $username, 
            $email, 
            $hashedPassword, 
            $namaFileBaru      
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: user.php?pesan=berhasil_tambah");
            exit;
        } else {
            echo "Gagal menyimpan ke database: " . mysqli_stmt_error($stmt);
        }
        
        mysqli_stmt_close($stmt);

    } else {
        echo "Gagal mempersiapkan query: " . mysqli_error($konek);
    }
    
    mysqli_close($konek);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah User</title> <link rel="shortcut icon" type="image/png" href="assets/images/logos/logo.png" />
  <link rel="stylesheet" href="assets/css/styles.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    
    <aside class="left-sidebar">
      <div>
        <div class="brand-logo d-flex align-items-center justify-content-between">
          <a href="./index.html" class="text-nowrap logo-img">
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
              <a class="sidebar-link" href="dashboard.php" aria-expanded="false"> <span>
                  <i class="ti ti-layout-dashboard"></i>
                </span>
                <span class="hide-menu">Dashboard</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="index.php" aria-expanded="false"> <span>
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
              <a class="sidebar-link" href="user.php" aria-expanded="false"> <span>
                  <i class="ti ti-user"></i>
                </span>
                <span class="hide-menu">Daftar User</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="buku.php" aria-expanded="false"> <span>
                  <i class="ti ti-book"></i>
                </span>
                <span class="hide-menu">Daftar Buku</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="peminjaman.php" aria-expanded="false"> <span>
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
            <div class="card w-100">
              <div class="card-body p-4">
                
                <h2>Tambah User Baru</h2>
                <br>
                <form method="post" action="tambah_user.php" enctype="multipart/form-data">
                  
                  <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="admin">Admin</option>
                        <option value="anggota">Anggota</option> 
                        </select>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                  </div>
                  
                  <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                  </div>
                  <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="showPassword" onclick="togglePassword()">
                    <label class="form-check-label" for="showPassword">
                      Perlihatkan Password
                    </label>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Upload Foto Profil</label>
                    <input type="file" name="foto" class="form-control" accept="image/jpeg, image/png, image/webp">
                  </div>

                  <button type="submit" class="btn btn-primary">Simpan</button>
                  <a href="user.php" class="btn btn-secondary">Batal</a>
                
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

  <script>
    function togglePassword() {
      const passField = document.getElementById("password");
      passField.type = passField.type === "password" ? "text" : "password";
    }
  </script>
  <script src="assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/sidebarmenu.js"></script>
  <script src="assets/js/app.min.js"></script>
  <script src="assets/libs/apexcharts/dist/apexcharts.min.js"></script>
  <script src="assets/libs/simplebar/dist/simplebar.js"></script>
  <script src="assets/js/dashboard.js"></script>
</body>

</html>