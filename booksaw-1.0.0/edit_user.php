<?php
session_start();
include "konek.php"; 


if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized"); 
    exit;
}


$edit_user_id = null;
$user_data = null;
$error_message = '';
$success_message = '';


if (isset($_GET['user_id']) && filter_var($_GET['user_id'], FILTER_VALIDATE_INT)) {
    $edit_user_id = (int)$_GET['user_id'];

    
    $query_select = "SELECT user_id, nama, role, username, email, foto FROM user WHERE user_id = ?";
    $stmt_select = mysqli_prepare($konek, $query_select);
    
    if ($stmt_select) {
        mysqli_stmt_bind_param($stmt_select, "i", $edit_user_id);
        mysqli_stmt_execute($stmt_select);
        $result_select = mysqli_stmt_get_result($stmt_select);
        $user_data = mysqli_fetch_assoc($result_select);
        mysqli_stmt_close($stmt_select);
        
        if (!$user_data) {
            header("Location: user.php?pesan=user_tidak_ditemukan");
            exit;
        }
    } else {
        $error_message = "Gagal mengambil data user: " . mysqli_error($konek);
    }
} else {
    header("Location: user.php?pesan=invalid_id");
    exit;
}



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['user_id']) || (int)$_POST['user_id'] !== $edit_user_id) {
         die("ID User tidak valid."); 
    }

    // Ambil data dari form
    $nama     = htmlspecialchars($_POST['nama']);
    $role     = htmlspecialchars($_POST['role']);
    $username = htmlspecialchars($_POST['username']);
    $email    = htmlspecialchars($_POST['email']);
    $password_input = $_POST['password']; 

    // --- Password Update Logic ---
    $hashedPassword = null;
    if (!empty($password_input)) {
        $hashedPassword = password_hash($password_input, PASSWORD_DEFAULT);
    }

    // --- Photo Update Logic ---
    $folderTujuan = "../img/user/"; 
    $namaFileBaru = $user_data['foto']; 
    $oldFileName = $user_data['foto']; 

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $tmpFile  = $_FILES['foto']['tmp_name'];
        $mimeType = mime_content_type($tmpFile);
        $allowedTypes = ['image/jpeg' => '.jpg', 'image/png' => '.png', 'image/webp' => '.webp'];

        if (array_key_exists($mimeType, $allowedTypes)) {
            $ext = $allowedTypes[$mimeType];
            $namaFileBaru = time() . '_' . rand(1000, 9999) . $ext;
            $pathSimpan = $folderTujuan . $namaFileBaru;

            if (move_uploaded_file($tmpFile, $pathSimpan)) {
                if (!empty($oldFileName) && file_exists($folderTujuan . $oldFileName)) {
                    unlink($folderTujuan . $oldFileName); 
                }
            } else {
                $error_message = "Gagal mengupload foto baru.";
                $namaFileBaru = $oldFileName; 
            }
        } else {
             $error_message = "Tipe file foto tidak didukung (Hanya JPG, PNG, WEBP). Foto tidak diubah.";
             $namaFileBaru = $oldFileName; 
        }
    }
    // --- End Photo Update Logic ---


    // --- Build and Execute UPDATE Query ---
    $params = []; 
    $types = "";   
    
    // Base query
    $query_update = "UPDATE user SET nama = ?, role = ?, username = ?, email = ?, foto = ?";
    $params[] = $nama;     $types .= "s";
    $params[] = $role;     $types .= "s";
    $params[] = $username; $types .= "s";
    $params[] = $email;    $types .= "s";
    $params[] = $namaFileBaru; $types .= "s"; 

    
    if ($hashedPassword !== null) {
        $query_update .= ", password = ?";
        $params[] = $hashedPassword;
        $types .= "s";
    }
    
    
    $query_update .= " WHERE user_id = ?";
    $params[] = $edit_user_id;
    $types .= "i";

    $stmt_update = mysqli_prepare($konek, $query_update);

    if ($stmt_update) {
        mysqli_stmt_bind_param($stmt_update, $types, ...$params); // Use splat operator (...)

        if (mysqli_stmt_execute($stmt_update)) {
            mysqli_stmt_close($stmt_update);
            mysqli_close($konek);
            header("Location: user.php?pesan=berhasil_edit");
            exit;
        } else {
            $error_message = "Gagal mengupdate data user: " . mysqli_stmt_error($stmt_update);
        }
        mysqli_stmt_close($stmt_update);
    } else {
        $error_message = "Gagal mempersiapkan query update: " . mysqli_error($konek);
    }
    
    if($error_message) {
         $user_data['nama'] = $nama;
         $user_data['role'] = $role;
         $user_data['username'] = $username;
         $user_data['email'] = $email;
    }

    if(isset($konek) && mysqli_ping($konek)) mysqli_close($konek); 
} 
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit User - <?php echo htmlspecialchars($user_data['nama'] ?? 'User'); ?></title> 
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
                
                <h2>Edit User: <?php echo htmlspecialchars($user_data['nama'] ?? ''); ?></h2>
                <br>

                <?php if ($error_message): ?>
                  <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>
                <?php if ($success_message): ?>
                   <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <?php if ($user_data): ?>
                <form method="post" action="edit_user.php?user_id=<?php echo $edit_user_id; ?>" enctype="multipart/form-data">
                  <input type="hidden" name="user_id" value="<?php echo $edit_user_id; ?>"> 
                  
                  <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($user_data['nama'] ?? ''); ?>" required>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="admin" <?php echo (($user_data['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="anggota" <?php echo (($user_data['role'] ?? '') === 'anggota') ? 'selected' : ''; ?>>Anggota</option> 
                    </select>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>" required>
                  </div>

                  <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required>
                  </div>
                  
                  <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti password">
                    <small class="form-text text-muted">Isi hanya jika Anda ingin mengubah password.</small>
                  </div>
                   <div class="form-check mb-4">
                      <input class="form-check-input" type="checkbox" id="showPassword" onclick="togglePassword()">
                      <label class="form-check-label" for="showPassword">Perlihatkan Password</label>
                   </div>

                  <div class="mb-3">
                     <label class="form-label">Foto Profil Saat Ini</label>
                     <div>
                       <?php if (!empty($user_data['foto']) && file_exists("../img/user/" . $user_data['foto'])): ?>
                           <img src="../img/user/<?php echo htmlspecialchars($user_data['foto']); ?>" alt="Foto Profil" style="max-height: 100px; border-radius: 5px; margin-bottom: 10px;">
                           <p><small><?php echo htmlspecialchars($user_data['foto']); ?></small></p>
                       <?php else: ?>
                           <p><small>Tidak ada foto profil.</small></p>
                       <?php endif; ?>
                     </div>
                    <label class="form-label">Upload Foto Profil Baru (Opsional)</label>
                    <input type="file" name="foto" class="form-control" accept="image/jpeg, image/png, image/webp">
                     <small class="form-text text-muted">Kosongkan jika tidak ingin mengganti foto. Mengupload file baru akan menggantikan foto lama.</small>
                  </div>

                  <button type="submit" class="btn btn-primary">Update User</button>
                  <a href="user.php" class="btn btn-secondary">Batal</a>
                
                </form>
                <?php else: ?>
                    <p>Data user tidak dapat dimuat.</p>
                    <a href="user.php" class="btn btn-secondary">Kembali ke Daftar User</a>
                <?php endif; ?>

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