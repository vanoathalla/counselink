<?php
// Mulai session di baris paling atas
session_start();
include '../koneksi.php'; // Sertakan file koneksi database Anda
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kalkulator Kualitas Tidur - Counselink</title>
  <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  
  <style>
    /* CSS GABUNGAN UNTUK SELURUH HALAMAN */
    body { 
        font-family: 'Josefin Sans', sans-serif; 
        color: #333; 
        background-color: #f8f9fa;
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

    /* === Gaya Konten (Kalkulator BMI & Stres) === */
    .content-container {
        max-width: 700px;
        margin: 50px auto;
    }
    .content-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        border: none;
    }
    .btn-hitung {
        background: linear-gradient(90deg, #7DC534, #36A6DB);
        border: none;
        color: white;
        border-radius: 50px;
        padding: 12px;
        font-weight: 700;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-hitung:hover {
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 90, 113, 0.3);
    }
    /* Menggunakan style yang sama dari 'cek_stres.php' */
    #hasilTidur .alert {
        border-radius: 10px;
        font-size: 1.1rem;
    }
    #hasilTidur .alert strong {
        font-size: 1.5rem;
        display: block;
        margin-top: 5px;
    }
    .question-item .form-label {
        font-weight: 600; 
        line-height: 1.4;
        font-size: 1.1rem; 
    }
    .stress-options { /* Kita gunakan style 'stress-options' lagi */
        display: flex;
        flex-wrap: wrap; 
        justify-content: space-between;
        gap: 10px;
        padding: 10px;
        background-color: #f8f9fa;
        border-radius: 8px;
        margin-top: 10px;
    }
    .stress-options .form-check {
        padding-left: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        flex-grow: 1; 
        min-width: 80px; 
    }
    .stress-options .form-check-input {
        margin-left: 0;
        margin-bottom: 5px;
        width: 1.25em; 
        height: 1.25em;
    }
    .stress-options .form-check label {
        font-size: 0.9rem;
        text-align: center;
    }
    
    /* Gaya sisa dari index.php */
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
    .modal-ui .modal-title { font-weight: 700; color: #005A71; width: 100%; text-align: center; font-size: 1.5rem; }
    .modal-ui .form-control, .modal-ui .form-select { border-radius: 8px; background-color: #f1f3f6; border: 1px solid #f1f3f6; transition: border-color 0.3s, box-shadow 0.3s; padding: 10px; }
    .modal-ui .form-control:focus, .modal-ui .form-select:focus { background-color: #fff; border-color: #008AAD; box-shadow: 0 0 0 0.25rem rgba(0, 138, 173, 0.25); }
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
        background: linear-gradient(90deg, #00bfa5, #00c6ff);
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
<body style="min-height: 100vh; display: flex; flex-direction: column;">

<nav class="navbar navbar-expand-lg navbar-light navbar-counselink sticky-top">
  <div class="container-fluid px-5">
    <a class="navbar-brand" href="index.php">
      <img src="../images/LOGO_CL_NOBG.png" alt="Counselink Logo">
      <span class="brand-text">Counselink</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-center">
        <li class="nav-item"> <a class="nav-link" href="artikel.php">Artikel & Wawasan</a> </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Asesmen Diri
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="penghitung_bmi.php">Penghitung BMI</a></li>
            <li><a class="dropdown-item" href="cek_stres.php">Tes Tingkat Stres</a></li>
            <li><a class="dropdown-item" href="kalkulator_kalori.php">Kalkulator Kalori (BMR)</a></li>
            <li><a class="dropdown-item" href="kalkulator_tidur.php">Kalkulator Kualitas Tidur</a></li>
            <li><a class="dropdown-item" href="cek_kecemasan.php">Tes Kecemasan</a></li>
          </ul>
        </li>
      </ul>
      <ul class="navbar-nav ms-auto align-items-center">
        <?php if (isset($_SESSION['login'])): ?>
          <li class="nav-item"><a href="../home.php" class="nav-link">Dashboard</a></li>
          <a href="index.php" class="nav-link" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</a>
        <?php else: ?>
          <li class="nav-item"> <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#loginModal">Login</a> </li>
          <li class="nav-item ms-2"> <a href="#" class="btn btn-daftar" data-bs-toggle="modal" data-bs-target="#registerModal">Daftar</a> </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="flex-grow-1">
    <div class="container content-container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Kalkulator Kualitas Tidur</h2>
            <p class="fs-5 text-muted">Jawab 5 pertanyaan berikut mengenai kebiasaan tidur Anda dalam SATU BULAN TERAKHIR.</p>
        </div>

        <div class="card content-card">
            <div class="card-body p-4 p-md-5">
                <form id="sleepForm">
                    
                    <div class="mb-4 question-item">
                        <label for="q1" class="form-label">1. Dalam semalam, berapa jam Anda *benar-benar* tidur (bukan hanya di tempat tidur)?</label>
                        <select class="form-select form-select-lg" id="q1" required>
                            <option value="" disabled selected>Pilih durasi tidur...</option>
                            <option value="0">Lebih dari 7 jam</option>
                            <option value="1">Antara 6 - 7 jam</option>
                            <option value="2">Antara 5 - 6 jam</option>
                            <option value="3">Kurang dari 5 jam</option>
                        </select>
                    </div>

                    <div class="mb-4 question-item">
                        <label class="form-label">2. Berapa lama waktu yang Anda butuhkan untuk terlelap setelah berbaring?</label>
                        <div class="stress-options">
                            <div class="form-check"><input class="form-check-input" type="radio" name="q2" value="0" required><label>Kurang 15 mnt</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q2" value="1"><label>15 - 30 mnt</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q2" value="2"><label>30 - 60 mnt</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q2" value="3"><label>Lebih 60 mnt</label></div>
                        </div>
                    </div>
                    
                    <div class="mb-4 question-item">
                        <label class="form-label">3. Seberapa sering Anda terbangun di tengah malam (karena toilet, mimpi buruk, dll)?</label>
                        <div class="stress-options">
                            <div class="form-check"><input class="form-check-input" type="radio" name="q3" value="0" required><label>Tidak Pernah</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q3" value="1"><label>1-2x / minggu</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q3" value="2"><label>3-4x / minggu</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q3" value="3"><label>Setiap Malam</label></div>
                        </div>
                    </div>

                    <div class="mb-4 question-item">
                        <label class="form-label">4. Saat bangun di pagi hari, seberapa segar Anda merasa?</label>
                        <div class="stress-options">
                            <div class="form-check"><input class="form-check-input" type="radio" name="q4" value="0" required><label>Sangat Segar</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q4" value="1"><label>Cukup Segar</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q4" value="2"><label>Kurang Segar</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q4" value="3"><label>Sangat Lelah</label></div>
                        </div>
                    </div>

                    <div class="mb-4 question-item">
                        <label class="form-label">5. Seberapa sering Anda merasa mengantuk berat saat beraktivitas di siang hari?</label>
                        <div class="stress-options">
                            <div class="form-check"><input class="form-check-input" type="radio" name="q5" value="0" required><label>Tidak Pernah</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q5" value="1"><label>Jarang</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q5" value="2"><label>Kadang-kadang</label></div>
                            <div class="form-check"><input class="form-check-input" type="radio" name="q5" value="3"><label>Sering</B></label></div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-hitung w-100 fs-5 mt-3">Lihat Kualitas Tidur Saya</button>
                </form>

                <div id="hasilTidur" class="mt-5 text-center">
                    </div>
            </div>
        </div>

        <div class="card content-card mt-4">
             <div class="card-body text-center p-4">
                <h5 class="fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Disclaimer Penting</h5>
                <p class="text-muted mb-0" style="line-height: 1.6;">Hasil tes ini BUKANLAH DIAGNOSIS MEDIS. Ini hanyalah alat bantu sederhana untuk refleksi diri. Jika Anda memiliki masalah tidur kronis yang mengganggu aktivitas sehari-hari, harap segera hubungi profesional kesehatan.</p>
             </div>
        </div>
    </div>
</main>

<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content" style="
      border-radius: 16px;
      padding: 10px;
      border: none;
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    ">
      
      <div class="modal-body text-center" style="padding: 30px 25px;">
        <h5 class="fw-bold mb-2">Logout?</h5>
        <p class="text-muted mb-4" style="font-size: 15px;">
          Kamu yakin ingin keluar dari akun?
        </p>

        <div class="d-flex justify-content-center gap-2">
          <button type="button" 
                  class="btn"
                  data-bs-dismiss="modal"
                  style="
                    border-radius: 50px;
                    padding: 8px 22px;
                    background: #f2f2f2;
                    font-weight: 600;
                  ">
            Batal
          </button>

          <a href="account/logout.php"
             class="btn text-white"
             style="
               border-radius: 50px;
               padding: 8px 22px;
               background: #b61a14ff;
               font-weight: 600;
             ">
            Logout
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<footer class="counselink-footer mt-auto">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 col-md-6 mb-4">
                <div class="footer-brand">
                    <img src="../images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="footer-logo">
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
                    <li><a href="#">Psikologi</a></li>
                    <li><a href="#">Kesehatan</a></li>
                    <li><a href="#">Kebugaran</a></li>
                    <li><a href="#">Hukum</a></li>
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
        <img src="../images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="modal-header-logo">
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
        <img src="../images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="modal-header-logo">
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
            <form method="post" action="register_process.php" id="registrationForm">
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

<script>
// Validasi Password Modal Register
  const passwordInput = document.getElementById('password');
  const confirmPasswordInput = document.getElementById('confirm_password');
  const passwordHelp = document.getElementById('passwordHelp');
  const regForm = document.getElementById('registrationForm');

  if (passwordInput && confirmPasswordInput && passwordHelp && regForm) {
    // ... (fungsi validatePassword sama seperti sebelumnya) ...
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
// Navbar Hide on Scroll
    let lastScrollTop = 0;
    const navbar = document.querySelector('.navbar-counselink');
    const navbarHeight = navbar.offsetHeight;

    window.addEventListener("scroll", function() {
    // ... (fungsi navbar hide sama seperti sebelumnya) ...
       let scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        if (scrollTop > lastScrollTop && scrollTop > navbarHeight) {
            navbar.style.top = `-${navbarHeight}px`;
        } else {
            navbar.style.top = "0";
        }
        lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
    }, false);

// Modal Loader Animation
    function setupModalAnimation(modalId) {
    // ... (fungsi setupModalAnimation sama seperti sebelumnya) ...
       const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('show.bs.modal', event => {
                const loader = modal.querySelector('.modal-loader');
                const formWrapper = modal.querySelector('.form-content-wrapper');
s               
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
</script>


<script>
document.getElementById('sleepForm').addEventListener('submit', function(event) {
    event.preventDefault(); // Mencegah form submit
    
    const form = event.target;
    const hasilDiv = document.getElementById('hasilTidur');
    
    // Ambil nilai dari setiap pertanyaan
    const q1 = form.elements['q1'].value;
    const q2 = form.elements['q2'].value;
    const q3 = form.elements['q3'].value;
    const q4 = form.elements['q4'].value;
    const q5 = form.elements['q5'].value;

    if (!q1 || !q2 || !q3 || !q4 || !q5) {
        hasilDiv.innerHTML = `
            <div class="alert alert-danger">
                Harap jawab semua 5 pertanyaan terlebih dahulu.
            </div>
        `;
        hasilDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return; // Hentikan eksekusi
    }
    
    // Hitung total skor (skor rendah = baik)
    let totalScore = parseInt(q1) + parseInt(q2) + parseInt(q3) + parseInt(q4) + parseInt(q5);
    
    // Skor maksimal: 5 pertanyaan * 3 poin = 15
    let kategori = '';
    let alertClass = '';
    let saran = '';
    
    if (totalScore <= 3) { // 0-3
        kategori = 'Kualitas Tidur Baik';
        alertClass = 'alert-success';
        saran = 'Pola tidur Anda sudah sangat baik. Pertahankan kebiasaan tidur yang sehat ini untuk menjaga kesehatan fisik dan mental Anda.';
    } else if (totalScore <= 7) { // 4-7
        kategori = 'Kualitas Tidur Cukup';
        alertClass = 'alert-info';
        saran = 'Kualitas tidur Anda cukup baik, namun ada sedikit ruang untuk perbaikan. Coba perhatikan konsistensi jam tidur Anda.';
    } else if (totalScore <= 11) { // 8-11
        kategori = 'Kualitas Tidur Buruk';
        alertClass = 'alert-warning';
        saran = 'Kualitas tidur Anda teridentifikasi buruk. Coba perbaiki *sleep hygiene* (kebersihan tidur) Anda, seperti mengurangi kafein di sore hari dan membatasi layar gadget sebelum tidur.';
    } else { // 12-15
        kategori = 'Kualitas Tidur Sangat Buruk';
        alertClass = 'alert-danger';
        saran = 'Kualitas tidur Anda sangat buruk dan berisiko mengganggu kesehatan. **Kami sangat menyarankan** Anda untuk berkonsultasi dengan profesional kesehatan atau ahli tidur.';
    }

    // Tampilkan hasil
    hasilDiv.innerHTML = `
        <div class="alert ${alertClass}">
            Skor Kualitas Tidur: <strong>${totalScore}</strong>
            Kategori: <strong>${kategori}</strong>
            <hr>
            <p class="mb-0 text-start" style="font-size: 1rem; line-height: 1.6;">${saran}</p>
        </div>
    `;
    
    // Otomatis scroll ke hasil
    hasilDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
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