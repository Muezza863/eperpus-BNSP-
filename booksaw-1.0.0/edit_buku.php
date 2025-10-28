<?php
session_start();
include "konek.php"; 

// --- Autentikasi Admin ---
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php?pesan=unauthorized"); 
    exit;
}
// --- Akhir Autentikasi ---

$edit_buku_id = null;
$book_data = null;
$error_message = '';
$success_message = ''; 


function createSafeFolderName($judul) {
    $safeName = strtolower($judul);
    $safeName = preg_replace('/[^a-z0-9]+/', '_', $safeName);
    $safeName = trim($safeName, '_');
    if (strlen($safeName) > 50) { $safeName = substr($safeName, 0, 50); }
    if (empty($safeName)) { $safeName = 'buku_' . time(); }
    return $safeName;
}


if (isset($_GET['buku_id']) && filter_var($_GET['buku_id'], FILTER_VALIDATE_INT)) {
    $edit_buku_id = (int)$_GET['buku_id'];


    $query_select = "SELECT buku_id, judul, pengarang, penerbit, tahun_terbit, sinopsis, kategori, gambar_sampul, file_pdf 
                     FROM buku 
                     WHERE buku_id = ?";
    $stmt_select = mysqli_prepare($konek, $query_select);
    
    if ($stmt_select) {
        mysqli_stmt_bind_param($stmt_select, "i", $edit_buku_id);
        mysqli_stmt_execute($stmt_select);
        $result_select = mysqli_stmt_get_result($stmt_select);
        $book_data = mysqli_fetch_assoc($result_select);
        mysqli_stmt_close($stmt_select);
        
        if (!$book_data) {
            header("Location: buku.php?pesan=buku_tidak_ditemukan");
            exit;
        }
    } else {
        $error_message = "Gagal mengambil data buku: " . mysqli_error($konek);
    }
} else {
    header("Location: buku.php?pesan=invalid_id");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['buku_id']) || (int)$_POST['buku_id'] !== $edit_buku_id) {
         die("ID Buku tidak valid untuk update."); 
    }

    $judulBuku    = htmlspecialchars($_POST['judul_buku']);
    $pengarang    = htmlspecialchars($_POST['pengarang']);
    $penerbit     = htmlspecialchars($_POST['penerbit']);
    $tahunTerbit  = htmlspecialchars($_POST['tahun_terbit']);
    $sinopsis     = htmlspecialchars($_POST['sinopsis']); 
    $kategori     = htmlspecialchars($_POST['kategori']);

    // --- Logika Update File ---
    $newDbPathSampul = $book_data['gambar_sampul']; 
    $newDbPathPDF = $book_data['file_pdf'];       
    $oldDbPathSampul = $book_data['gambar_sampul'];
    $oldDbPathPDF = $book_data['file_pdf'];
    $filesToDelete = []; 

    
    $baseFolderServer = "../img/buku/"; 
    
    $safeFolderName = createSafeFolderName($judulBuku);
    $folderTujuanServer = $baseFolderServer . $safeFolderName . "/";

    
    if (!is_dir($folderTujuanServer)) {
        mkdir($folderTujuanServer, 0777, true);
    }

    if (isset($_FILES['gambar_sampul']) && $_FILES['gambar_sampul']['error'] === UPLOAD_ERR_OK) {
        $tmpFileSampul = $_FILES['gambar_sampul']['tmp_name'];
        $mimeTypeSampul = mime_content_type($tmpFileSampul);
        $allowedTypesSampul = ['image/jpeg' => '.jpg', 'image/png' => '.png', 'image/webp' => '.webp'];

        if (array_key_exists($mimeTypeSampul, $allowedTypesSampul)) {
            $extSampul = $allowedTypesSampul[$mimeTypeSampul];
            $namaFileSampul = "sampul_" . time() . '_' . rand(100,999) . $extSampul;
            $pathSimpanSampulServer = $folderTujuanServer . $namaFileSampul;

            if (move_uploaded_file($tmpFileSampul, $pathSimpanSampulServer)) {

                $newDbPathSampul = $safeFolderName . "/" . $namaFileSampul;
                if (!empty($oldDbPathSampul)) {
                    
                    $oldFolderServer = $baseFolderServer . dirname($oldDbPathSampul) . "/";
                    $oldFilePathServer = $oldFolderServer . basename($oldDbPathSampul);
                    if ($oldFilePathServer !== $pathSimpanSampulServer) { // Pastikan file lama beda dgn yg baru
                       $filesToDelete[] = $oldFilePathServer;
                    }
                }
            } else { $error_message .= " Gagal memindahkan gambar sampul baru."; }
        } else { $error_message .= " Tipe file sampul baru tidak valid."; }
    }

    if (isset($_FILES['pdf_buku']) && $_FILES['pdf_buku']['error'] === UPLOAD_ERR_OK) {
        $tmpFilePDF = $_FILES['pdf_buku']['tmp_name'];
        $mimeTypePDF = mime_content_type($tmpFilePDF);
        $allowedTypesPDF = ['application/pdf' => '.pdf'];

        if (array_key_exists($mimeTypePDF, $allowedTypesPDF)) {
            $extPDF = $allowedTypesPDF[$mimeTypePDF];
            $namaFilePDF = "buku_" . time() . '_' . rand(100,999) . $extPDF;
            $pathSimpanPDFServer = $folderTujuanServer . $namaFilePDF;

            if (move_uploaded_file($tmpFilePDF, $pathSimpanPDFServer)) {

                $newDbPathPDF = $safeFolderName . "/" . $namaFilePDF;
                 if (!empty($oldDbPathPDF)) {
                    
                    $oldFolderServer = $baseFolderServer . dirname($oldDbPathPDF) . "/";
                    $oldFilePathServer = $oldFolderServer . basename($oldDbPathPDF);
                     if ($oldFilePathServer !== $pathSimpanPDFServer) {
                        $filesToDelete[] = $oldFilePathServer;
                     }
                }
            } else { $error_message .= " Gagal memindahkan file PDF baru."; }
        } else { $error_message .= " Tipe file PDF baru tidak valid."; }
    }
    // --- Akhir Logika Update File ---


    // --- Proses UPDATE ke Database ---
    if (empty(trim($error_message))) { 
        $query_update = "UPDATE buku SET 
                            judul = ?, 
                            pengarang = ?, 
                            penerbit = ?, 
                            tahun_terbit = ?, 
                            sinopsis = ?, 
                            kategori = ?, 
                            gambar_sampul = ?, 
                            file_pdf = ? 
                        WHERE buku_id = ?";
        
        $stmt_update = mysqli_prepare($konek, $query_update);

        if ($stmt_update) {
            
            mysqli_stmt_bind_param($stmt_update, "ssssssssi", 
                $judulBuku, 
                $pengarang, 
                $penerbit, 
                $tahunTerbit, 
                $sinopsis, 
                $kategori, 
                $newDbPathSampul, 
                $newDbPathPDF,    
                $edit_buku_id
            );

            if (mysqli_stmt_execute($stmt_update)) {
                mysqli_stmt_close($stmt_update);


                foreach ($filesToDelete as $file) {
                    if (file_exists($file)) {
                        unlink($file);
                    }
                }

                mysqli_close($konek);
                header("Location: buku.php?pesan=berhasil_edit");
                exit;
            } else {
                $error_message = "Gagal mengupdate data buku: " . mysqli_stmt_error($stmt_update);
            }
            mysqli_stmt_close($stmt_update);
        } else {
            $error_message = "Gagal mempersiapkan query update: " . mysqli_error($konek);
        }
    }
    // --- Akhir Proses UPDATE ---
    
    
    if ($error_message) {
         $book_data['judul'] = $judulBuku;
         $book_data['pengarang'] = $pengarang;
         $book_data['penerbit'] = $penerbit;
         $book_data['tahun_terbit'] = $tahunTerbit;
         $book_data['sinopsis'] = $_POST['sinopsis']; 
         $book_data['kategori'] = $kategori;
         
    }
    
    if(isset($konek) && mysqli_ping($konek)) mysqli_close($konek); 
} 
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Buku - <?php echo htmlspecialchars($book_data['judul'] ?? 'Buku'); ?></title> 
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
                
                <h2>Edit Buku: <?php echo htmlspecialchars($book_data['judul'] ?? ''); ?></h2>
                <br>

                <?php if ($error_message): ?>
                  <div class="alert alert-danger"><?php echo nl2br($error_message);  ?></div>
                <?php endif; ?>

                <?php if ($book_data):  ?>
                <form method="post" action="edit_buku.php?buku_id=<?php echo $edit_buku_id; ?>" enctype="multipart/form-data">
                  <input type="hidden" name="buku_id" value="<?php echo $edit_buku_id; ?>"> 
                  
                  <div class="mb-3">
                    <label class="form-label">Judul Buku</label>
                    <input type="text" name="judul_buku" class="form-control" value="<?php echo htmlspecialchars($book_data['judul'] ?? ''); ?>" required>
                  </div>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label class="form-label">Pengarang</label>
                        <input type="text" name="pengarang" class="form-control" value="<?php echo htmlspecialchars($book_data['pengarang'] ?? ''); ?>" required>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label class="form-label">Penerbit</label>
                        <input type="text" name="penerbit" class="form-control" value="<?php echo htmlspecialchars($book_data['penerbit'] ?? ''); ?>" required>
                      </div>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label class="form-label">Tahun Terbit</label>
                        <input type="text" name="tahun_terbit" class="form-control" value="<?php echo htmlspecialchars($book_data['tahun_terbit'] ?? ''); ?>" pattern="\d{4}" title="Masukkan 4 digit tahun (contoh: 2024)" required>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" class="form-control" value="<?php echo htmlspecialchars($book_data['kategori'] ?? ''); ?>" required>
                      </div>
                    </div>
                  </div>
                  
                  <div class="mb-3">
                    <label class="form-label">Sinopsis</label>
                    <textarea name="sinopsis" class="form-control" rows="5"><?php echo htmlspecialchars($book_data['sinopsis'] ?? ''); ?></textarea>
                  </div>

                  <div class="mb-3">
                     <label class="form-label">Gambar Sampul Saat Ini</label>
                     <div>
                       <?php if (!empty($book_data['gambar_sampul']) && file_exists("../img/buku/" . $book_data['gambar_sampul'])): ?>
                           <img src="../img/buku/<?php echo htmlspecialchars($book_data['gambar_sampul']); ?>" alt="Sampul Saat Ini" style="max-height: 150px; border-radius: 5px; margin-bottom: 10px;">
                           <p><small><?php echo htmlspecialchars($book_data['gambar_sampul']); ?></small></p>
                       <?php else: ?>
                           <p><small>Tidak ada gambar sampul.</small></p>
                       <?php endif; ?>
                     </div>
                    <label class="form-label">Upload Gambar Sampul Baru (JPG, PNG, WEBP) - Opsional</label>
                    <input type="file" name="gambar_sampul" class="form-control" accept="image/jpeg, image/png, image/webp">
                     <small class="form-text text-muted">Kosongkan jika tidak ingin mengganti gambar.</small>
                  </div>

                  <div class="mb-3">
                      <label class="form-label">File Buku Saat Ini (PDF)</label>
                       <div>
                       <?php if (!empty($book_data['file_pdf']) && file_exists("../img/buku/" . $book_data['file_pdf'])): ?>
                           <p><a href="../img/buku/<?php echo htmlspecialchars($book_data['file_pdf']); ?>" target="_blank"><?php echo htmlspecialchars(basename($book_data['file_pdf'])); ?></a></p>
                       <?php else: ?>
                           <p><small>Tidak ada file PDF.</small></p>
                       <?php endif; ?>
                     </div>
                    <label class="form-label">Upload File Buku Baru (PDF) - Opsional</label>
                    <input type="file" name="pdf_buku" class="form-control" accept="application/pdf">
                     <small class="form-text text-muted">Kosongkan jika tidak ingin mengganti file PDF.</small>
                  </div>

                  <button type="submit" class="btn btn-primary">Update Buku</button>
                  <a href="buku.php" class="btn btn-secondary">Batal</a>
                
                </form>
                <?php else: ?>
                    <p>Data buku tidak dapat dimuat.</p>
                     <a href="buku.php" class="btn btn-secondary">Kembali ke Daftar Buku</a>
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

  <script src="assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/sidebarmenu.js"></script>
  <script src="assets/js/app.min.js"></script>
  <script src="assets/libs/apexcharts/dist/apexcharts.min.js"></script>
  <script src="assets/libs/simplebar/dist/simplebar.js"></script>
  <script src="assets/js/dashboard.js"></script>
</body>
</html>