<?php
session_start();
include 'koneksi.php'; 

$login_error = ""; 

if (isset($_POST['login'])) {
    $identifier = $_POST['username']; // Bisa berupa Username ATAU Email
    $password = $_POST['password'];

    // -----------------------------------------------------------
    // 1. CEK KE TABEL USERS (Untuk Admin & User Biasa)
    // -----------------------------------------------------------
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? OR email=?");
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user) {
        // Verifikasi Password User/Admin
        if (password_verify($password, $user['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama_panjang'] = $user['nama_panjang'];
            $_SESSION['role'] = $user['role'];
            
            // Redirect berdasarkan role
            if ($user['role'] == 'admin') {
                header("Location: admin/home_admin.php");
            } else {
                header("Location: home.php");
            }
            exit;
        } else {
            $login_error = "Password salah!";
        }
    } else {
        // -----------------------------------------------------------
        // 2. JIKA TIDAK KETEMU DI USERS, CEK KE TABEL MITRA (KONSELOR)
        // -----------------------------------------------------------
        
        $mitra_found = false;
        // Daftar tabel mitra dan kolom ID-nya
        $tables = [
            'dokter'    => 'id_dokter',
            'psikolog'  => 'id_psikolog',
            'pengacara' => 'id_pengacara',
            'trainer'   => 'id_trainer'
        ];

        foreach ($tables as $table => $id_col) {
            // Cek login menggunakan Email di tabel mitra (karena mitra biasanya login via email)
            // Jika Anda ingin mitra juga bisa login via username (jika ada kolom username), tambahkan OR username=?
            $stmt_mitra = $conn->prepare("SELECT * FROM $table WHERE email = ?");
            $stmt_mitra->bind_param("s", $identifier);
            $stmt_mitra->execute();
            $res_mitra = $stmt_mitra->get_result();
            $data_mitra = $res_mitra->fetch_assoc();
            $stmt_mitra->close();

            if ($data_mitra) {
                // Cek Password
                if (password_verify($password, $data_mitra['password'])) {
                    $_SESSION['login'] = true;
                    // Simpan ID spesifik (misal: id_dokter) ke dalam session id_user agar konsisten
                    $_SESSION['id_user'] = $data_mitra[$id_col]; 
                    $_SESSION['nama_panjang'] = $data_mitra['nama'];
                    $_SESSION['email'] = $data_mitra['email'];
                    $_SESSION['role'] = 'konselor'; // Set role umum sebagai konselor
                    $_SESSION['jenis_konselor'] = $table; // Simpan jenis (dokter/psikolog/dll)
                    
                    header("Location: konselor/konselor_dashboard.php");
                    exit;
                } else {
                    $login_error = "Password salah (Akun Mitra " . ucfirst($table) . ")!";
                    $mitra_found = true; // User ketemu tapi pass salah, stop loop
                    break; 
                }
            }
        }

        if (empty($login_error) && !$mitra_found) {
             $login_error = "Username atau Email tidak terdaftar!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Counselink - Jembatan Bimbingan Profesional Anda</title>
  <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  
  <style>
    /* CSS GABUNGAN UNTUK SELURUH HALAMAN */
    body { 
        font-family: 'Josefin Sans', sans-serif; 
        color: #333; 
    }
    

    /* === Gaya Navbar Counselink === */
    .navbar-counselink {
        background: linear-gradient(90deg, #7DC534, #36A6DB);
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        padding: 0.5rem 0;
        transition: top 0.4s ease-in-out;
    }
    .navbar-counselink .navbar-brand { display: flex; align-items: center; }
    .navbar-counselink .navbar-brand img { height: 45px; }
    .navbar-counselink .brand-text { font-size: 1.6rem; font-weight: 700; color: #ffffffff; margin-left: 12px; }
    .navbar-counselink .nav-link { color: #ffffffff; font-weight: 600; font-size: 1rem; margin: 0 15px; transition: color 0.3s ease; }
    .navbar-counselink .nav-link:hover, .navbar-counselink .nav-link.active { color: #111313ff; }
    .navbar-counselink .btn-daftar { background-color: #184a62ff; color: white; border-radius: 50px; padding: 8px 25px; font-weight: 700; font-size: 0.9rem; transition: background-color 0.3s, transform 0.2s; }
    .navbar-counselink .btn-daftar:hover { background-color: #7DC534; transform: translateY(-2px); }
    .dropdown-menu { border-radius: 10px; border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
    .dropdown-item { font-size: 0.95rem; }
    .dropdown-item:hover { background-color: #f1f3f6; color: #7DC534; }
    @media (min-width: 992px) {
      .navbar-counselink .dropdown:hover .dropdown-menu {
        display: block;
        margin-top: 0;
      }
    }

    /* === Gaya Konten Utama === */
    .carousel-container {
      width: 1323px;
      max-width: 95%;
      margin: 50px auto;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
    }
    .carousel-inner img {
      width: 100%;
      height: 437px;
      object-fit: cover;
      border-radius: 20px;
    }
    .carousel-item {
      transition: transform 1s ease-in-out, opacity 0.8s ease-in-out;
    }
    .why-section {
      background: #e6fff8;
      padding: 90px 0;
      position: relative;
      overflow: hidden;
    }
    .why-section::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 100%;
      height: 120px;
      background: url('wave.svg') no-repeat bottom;
      background-size: cover;
    }
    .why-card {
      background: white;
      border-radius: 18px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      padding: 35px 25px;
      text-align: center;
      transition: 0.3s;
      height: 100%;
    }
    .why-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 8px 18px rgba(0,0,0,0.1);
    }
    .why-card i {
      font-size: 3rem;
      color: #00bfa5;
      margin-bottom: 20px;
    }
    .hero-text { position: absolute; top: 50%; left: 10%; transform: translateY(-50%); color: white; text-shadow: 1px 1px 4px rgba(0,0,0,0.6); }
    .hero-text h1 { font-size: 2.5rem; font-weight: bold; }
    .hero-text p { font-size: 1.2rem; }
    
    /* BAGIAN 2 */
    .service-section {
      padding: 90px 0 70px;
      text-align: center;
      background-color: white;
    }
    .service-card {
      background: white;
      border-radius: 18px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      transition: 0.3s;
      cursor: pointer;
      padding: 45px 25px;
      height: 100%;
    }
    .service-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 8px 22px rgba(0,0,0,0.12);
    }
    .service-card i {
      font-size: 3.2rem;
      color: #00bfa5;
      margin-bottom: 15px;
    }

    
    .fade-in-section {
        opacity: 0;
        transform: translateY(40px);
        transition: opacity 0.8s ease-out, transform 0.8s ease-out;
    }
    .fade-in-section.is-visible {
        opacity: 1;
        transform: translateY(0);
    }
    
    .modal-ui .modal-content { border-radius: 15px; border: none; position: relative; overflow: visible; }
    .modal-ui .modal-header { border-bottom: none; padding-top: 55px; }
    .modal-ui .modal-header-logo-container {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translate(-50%, -50%);
        background-color: #008AAD;
        border-radius: 50%;
        padding: 15px;
        box-shadow: 0 4px 12px rgba(0, 90, 113, 0.3);
        z-index: 1056;
    }
    .modal-ui .modal-header-logo { height: 50px; }
    .modal-ui .modal-title { font-weight: 700; color: #36A6DB; width: 100%; text-align: center; font-size: 1.5rem; }
    .modal-ui .form-control, .modal-ui .form-select { border-radius: 8px; background-color: #f1f3f6; border: 1px solid #f1f3f6; transition: border-color 0.3s, box-shadow 0.3s; padding: 10px; }
    .modal-ui .form-control:focus, .modal-ui .form-select:focus { background-color: #fff; border-color: #7DC534; box-shadow: 0 0 0 0.25rem rgba(0, 138, 173, 0.25); }
    .modal-ui .btn-primary { background: linear-gradient(90deg, #7DC534, #36A6DB); border: none; border-radius: 50px; padding: 12px; font-weight: 700; transition: transform 0.2s, box-shadow 0.2s; }
    .modal-ui .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 90, 113, 0.3); }
    .modal-ui .modal-footer { border-top: none; }
    .form-content-wrapper { display: none; }

    .modal-loader { display: flex; justify-content: center; align-items: center; min-height: 200px; }
    .counselink-loader { display: flex; gap: 8px; }
    .counselink-loader div { width: 12px; height: 12px; background-color: #008AAD; border-radius: 50%; animation: pulse 1.4s infinite ease-in-out both; }
    .counselink-loader .dot-1 { animation-delay: -0.32s; }
    .counselink-loader .dot-2 { animation-delay: -0.16s; }
    @keyframes pulse { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1.0); } }

    .counselink-footer {
        background: linear-gradient(90deg, #36A6DB, #7DC534);
        color: #ffffffff;
        padding-top: 80px;
        padding-bottom: 30px;
        position: relative;
    }
    .counselink-footer::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 120px;
    }
    .counselink-footer .footer-brand {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
    }
    .counselink-footer .footer-logo {
        height: 40px;
        margin-right: 12px;
    }
    .counselink-footer .footer-brand-text {
        font-size: 1.5rem;
        font-weight: 700;
        color: #FFFFFF;
    }
    .counselink-footer .contact-info li {
        margin-bottom: 10px;
        display: flex;
        align-items: center;
    }
    .counselink-footer .contact-info i {
        color: #FFFFFF;
        margin-right: 10px;
        font-size: 1.2rem;
    }
    .counselink-footer h5 {
        font-weight: 700;
        color: #FFFFFF;
        margin-bottom: 20px;
        font-size: 1.1rem;
    }
    .counselink-footer a {
        color: #e0f7fa;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    .counselink-footer .list-unstyled li a:hover {
        color: #FFFFFF;
        text-decoration: underline;
    }
    .footer-bottom {
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        padding-top: 20px;
        margin-top: 30px;
        text-align: center;
        color: #b2ebf2;
        font-size: 0.9rem;
    }

    
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light navbar-counselink sticky-top">
  <div class="container-fluid px-5">
    <a class="navbar-brand" href="index.php">
      <img src="images/LOGO_CL_NOBG.png" alt="Counselink Logo">
      <span class="brand-text">Counselink</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-center">
        <li class="nav-item"> <a class="nav-link" href="beranda/artikel.php">Artikel & Wawasan</a> </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Asesmen Diri
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="beranda/penghitung_bmi.php">Penghitung BMI</a></li>
            <li><a class="dropdown-item" href="beranda/cek_stres.php">Tes Tingkat Stres</a></li>
            <li><a class="dropdown-item" href="beranda/kalkulator_kalori.php">Kalkulator Kalori (BMR)</a></li>
            <li><a class="dropdown-item" href="beranda/kalkulator_tidur.php">Kalkulator Kualitas Tidur</a></li>
            <li><a class="dropdown-item" href="beranda/cek_kecemasan.php">Tes Kecemasan</a></li>
          </ul>
        </li>
      </ul>
      <ul class="navbar-nav ms-auto align-items-center">
        <?php if (isset($_SESSION['login'])): ?>
          <li class="nav-item"><a href="home.php" class="nav-link">Dashboard</a></li>
          <li class="nav-item"><a href="account/logout.php" class="nav-link">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"> <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#loginModal">Login</a> </li>
          <li class="nav-item ms-2"> <a href="#" class="btn btn-daftar" data-bs-toggle="modal" data-bs-target="#registerModal">Daftar</a> </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-3">
    <?php if(isset($_GET['status'])): ?>
        <?php if($_GET['status'] == 'reg_success'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Pendaftaran Berhasil!</strong> Silakan login menggunakan akun Anda.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif($_GET['status'] == 'reg_failed'): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Pendaftaran Gagal!</strong> <?php echo htmlspecialchars((isset($_GET['error_msg'])) ? $_GET['error_msg'] : 'Username, NIK, atau email mungkin sudah digunakan.'); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div id="mainCarousel" class="carousel slide carousel-container" data-bs-ride="carousel" data-bs-interval="5000">
  <div class="carousel-inner">
    <div class="carousel-item active">
      <img src="images/banner1.png" class="d-block w-100" alt="Slide 1">
    </div>
    <div class="carousel-item">
      <img src="images/banner2.png" class="d-block w-100" alt="Slide 2">
    </div>
    <div class="carousel-item">
      <img src="images/banner3.png" class="d-block w-100" alt="Slide 3">
    </div>
  </div>
  <button class="carousel-control-prev" type="button" data-bs-target="#mainCarousel" data-bs-slide="prev">
    <span class="carousel-control-prev-icon"></span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#mainCarousel" data-bs-slide="next">
    <span class="carousel-control-next-icon"></span>
  </button>
</div>

<section class="why-section fade-in-section" id="kenapa">
    <div class="container text-center">
      <h2 class="fw-bold mb-5">Kenapa Harus Memilih Layanan Kami?</h2>
      <div class="row g-4">
        <div class="col-md-4">
          <div class="why-card">
            <i class="bi bi-person-check"></i>
            <h5>Profesional & Terpercaya</h5>
            <p> Konsultasi langsung dengan para ahli berpengalaman di bidang kesehatan, psikologi, kebugaran, dan hukum.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="why-card">
            <i class="bi bi-clock-history"></i>
            <h5>Akses Cepat & Mudah</h5>
            <p> Dapatkan layanan konsultasi hanya dengan beberapa klik, kapan pun dan di mana pun kamu berada.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="why-card">
            <i class="bi bi-shield-lock"></i>
            <h5>Privasi Terjamin</h5>
            <p> Setiap percakapan dan data pribadi kamu dijaga kerahasiaannya dengan sistem keamanan terbaik.</p>
          </div>
        </div>
      </div>
    </div>
</section>

  <section class="service-section" id="layanan">
    <div class="container">
      <h2 class="fw-bold mb-5" data-fade>Layanan Kami</h2>
      <div class="row g-4">
        <div class="col-md-3" data-fade>
          <a href="bidang/kesehatan/kesehatan.php" style="text-decoration:none;color:inherit;">
            <div class="service-card">
              <i class="bi bi-heart-pulse"></i>
              <h5>Kesehatan</h5>
            </div>
          </a>
        </div>
        <div class="col-md-3" data-fade>
          <a href="bidang/psikologi/psikologi.php" style="text-decoration:none;color:inherit;">
            <div class="service-card">
              <i class="bi bi-emoji-smile"></i>
              <h5>Psikologi</h5>
            </div>
          </a>
        </div>
        <div class="col-md-3" data-fade>
          <a href="bidang/kebugaran/kebugaran.php" style="text-decoration:none;color:inherit;">
            <div class="service-card">
              <i class="bi bi-bicycle"></i>
              <h5>Kebugaran</h5>
            </div>
          </a>
        </div>
        <div class="col-md-3" data-fade>
          <a href="bidang/hukum/hukum.php" style="text-decoration:none;color:inherit;">
            <div class="service-card">
              <i class="bi bi-bank"></i>
              <h5>Hukum</h5>
            </div>
          </a>
        </div>
      </div>
    </div>
  </section>

<footer class="counselink-footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 col-md-6 mb-4">
                <div class="footer-brand">
                    <img src="images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="footer-logo">
                    <span class="footer-brand-text">Counselink</span>
                </div>
                <ul class="list-unstyled contact-info">
                    <li>
                        <i class="bi bi-envelope-fill"></i>
                        <a href="mailto:helpcounselink@gmail.com">helpcounselink@gmail.com</a>
                    </li>
                    <li>
                        <i class="bi bi-telephone-fill"></i>
                        <span>08123456789</span>
                    </li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <h5>Layanan</h5>
                <ul class="list-unstyled">
                    <li><a href="bidang/psikologi/psikologi.php">Psikologi</a></li>
                    <li><a href="bidang/kesehatan/kesehatan.php">Kesehatan</a></li>
                    <li><a href="bidang/kebugaran/kebugaran.php">Kebugaran</a></li>
                    <li><a href="bidang/hukum/hukum.php">Hukum</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-12 mb-4">
                <h5>Perusahaan</h5>
                <ul class="list-unstyled">
                    <li><a href="#">Tentang Kami</a></li>
                    <li><a href="#">Syarat & Ketentuan</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Counselink. All rights reserved.</p>
        </div>
    </div>
</footer>

<div class="modal fade modal-ui" id="loginModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header-logo-container">
        <img src="images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="modal-header-logo">
      </div>
      <div class="modal-header">
        <h5 class="modal-title">Selamat Datang Kembali</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="modal-loader">
            <div class="counselink-loader"> <div class="dot-1"></div> <div class="dot-2"></div> <div class="dot-3"></div> </div>
        </div>
        
        <div class="form-content-wrapper">
            <?php if (!empty($login_error)): ?>
                <div class="alert alert-danger py-2"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <form method="post" action="index.php">
              <div class="mb-3">
                  <label class="form-label">Username atau Email</label>
                  <input type="text" name="username" class="form-control" required>
              </div>
              
              <div class="mb-4">
                  <label class="form-label">Password</label>
                  <div class="input-group">
                      <input type="password" name="password" id="loginPassword" class="form-control" required>
                      <span class="input-group-text" onclick="togglePass('loginPassword', 'iconLogin')" style="cursor: pointer;">
                          <i class="bi bi-eye" id="iconLogin"></i>
                      </span>
                  </div>
              </div>
              
              <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
            </form>
        </div>
      </div>
      <div class="modal-footer justify-content-center">
        <p>Belum punya akun? <a href="#" data-bs-toggle="modal" data-bs-target="#registerModal" data-bs-dismiss="modal">Daftar disini</a></p>
      </div>
    </div>
  </div>
</div>

<div class="modal fade modal-ui" id="registerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header-logo-container">
        <img src="images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="modal-header-logo">
      </div>
      <div class="modal-header">
        <h5 class="modal-title">Buat Akun Counselink Anda</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="modal-loader">
            <div class="counselink-loader"> <div class="dot-1"></div> <div class="dot-2"></div> <div class="dot-3"></div> </div>
        </div>
        <div class="form-content-wrapper">
            <form method="post" action="account/register_process.php" id="registrationForm">
              <div class="row">
                <div class="col-md-6"><div class="mb-2"><label class="form-label">Nama Lengkap</label><input type="text" name="nama_panjang" class="form-control" required></div></div>
                <div class="col-md-6"><div class="mb-2"><label class="form-label">NIK</label><input type="text" name="nik" class="form-control" placeholder="16 digit" minlength="16" maxlength="16" required></div></div>
              </div>
              <div class="row">
                <div class="col-md-6"><div class="mb-2"><label class="form-label">Tanggal Lahir</label><input type="date" name="tgl_lahir" class="form-control" required></div></div>
                <div class="col-md-6"><div class="mb-2"><label class="form-label">Jenis Kelamin</label><select name="jenis_kelamin" class="form-select" required><option value="" disabled selected>Pilih...</option><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select></div></div>
              </div>
              <div class="row">
                 <div class="col-md-6"><div class="mb-2"><label class="form-label">Nomor Telepon</label><input type="tel" name="no_telepon" class="form-control" placeholder="Contoh: 08123456789" required></div></div>
                 <div class="col-md-6"><div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div></div>
              </div>
              <div class="mb-2"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="1" required></textarea></div>
              <hr class="my-3">
              <div class="row">
                <div class="col-md-6"><div class="mb-2"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required></div></div>
              </div>
              <div class="row">
                <div class="col-md-6"><div class="mb-2"><label class="form-label">Password</label><input type="password" name="password" id="password" class="form-control" required></div></div>
                <div class="col-md-6"><div class="mb-2"><label class="form-label">Konfirmasi Password</label><input type="password" name="confirm_password" id="confirm_password" class="form-control" required><div id="passwordHelp" class="form-text text-danger d-none">Password tidak cocok!</div></div></div>
              </div>
              <button type="submit" name="register" class="btn btn-primary w-100 mt-3">Daftar Akun Baru</button>
            </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<?php if (!empty($login_error)): ?>
<script>
  var loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
  loginModal.show();
</script>
<?php endif; ?>

<script>
  const passwordInput = document.getElementById('password');
  const confirmPasswordInput = document.getElementById('confirm_password');
  const passwordHelp = document.getElementById('passwordHelp');
  const regForm = document.getElementById('registrationForm');

  if (passwordInput && confirmPasswordInput && passwordHelp && regForm) {
      function validatePassword() {
        if (passwordInput.value !== confirmPasswordInput.value) {
          confirmPasswordInput.classList.add('is-invalid');
          passwordHelp.classList.remove('d-none');
          return false;
        } else {
          confirmPasswordInput.classList.remove('is-invalid');
          passwordHelp.classList.add('d-none');
          return true;
        }
      }
      confirmPasswordInput.addEventListener('keyup', validatePassword);
      regForm.addEventListener('submit', function(event) {
        if (!validatePassword()) {
          event.preventDefault();
          alert('Password dan Konfirmasi Password tidak cocok.');
        }
      });
  }
</script>

<script>
    let lastScrollTop = 0;
    const navbar = document.querySelector('.navbar-counselink');
    const navbarHeight = navbar.offsetHeight;

    window.addEventListener("scroll", function() {
        let scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        if (scrollTop > lastScrollTop && scrollTop > navbarHeight) {
            navbar.style.top = `-${navbarHeight}px`;
        } else {
            navbar.style.top = "0";
        }
        lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
    }, false);

    function setupModalAnimation(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('show.bs.modal', event => {
                const loader = modal.querySelector('.modal-loader');
                const formWrapper = modal.querySelector('.form-content-wrapper');
                
                loader.style.display = 'flex';
                formWrapper.style.display = 'none';
                
                setTimeout(() => {
                    loader.style.display = 'none';
                    formWrapper.style.display = 'block';
                }, 700);
            });
        }
    }
    
    setupModalAnimation('loginModal');
    setupModalAnimation('registerModal');

    // ================= [BARU] SCRIPT ANIMASI FADE-IN ON SCROLL =================
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                // Hentikan observasi setelah animasi berjalan agar tidak berulang
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1 // Picu animasi saat 10% dari elemen terlihat
    });

    // Pilih semua section yang ingin diberi efek
    const sectionsToAnimate = document.querySelectorAll('.fade-in-section');
    sectionsToAnimate.forEach((section) => {
        observer.observe(section);
    });
</script>

<script>
// Fungsi untuk memunculkan/menyembunyikan password
function togglePass(inputId, iconId) {
    var input = document.getElementById(inputId);
    var icon = document.getElementById(iconId);
    
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("bi-eye");
        icon.classList.add("bi-eye-slash"); // Ikon mata dicoret
    } else {
        input.type = "password";
        icon.classList.remove("bi-eye-slash");
        icon.classList.add("bi-eye"); // Ikon mata biasa
    }
}
</script>

</body>
</html>