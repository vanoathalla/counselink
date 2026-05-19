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
  <title>Kalkulator Kebutuhan Kalori (BMR/TDEE) - Counselink</title>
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
    #hasilBMR .alert {
        border-radius: 10px;
    }
    #hasilBMR .alert h4 {
        font-weight: 700;
        color: #005A71; /* Sesuaikan dengan warna tema */
        font-size: 1.3rem;
        margin-bottom: 10px;
    }
    #hasilBMR .alert .bmr-result {
        font-size: 1rem;
        color: #555;
    }
    #hasilBMR .alert .tdee-result {
        font-size: 1.5rem;
        font-weight: 700;
        display: block;
        color: #333;
    }
    #hasilBMR .goal-section {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #ddd;
    }
    #hasilBMR .goal-section h5 {
        font-size: 1.1rem;
        font-weight: 700;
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
            <h2 class="fw-bold">Kalkulator Kebutuhan Kalori Harian</h2>
            <p class="fs-5 text-muted">Hitung BMR dan TDEE Anda untuk mengetahui kebutuhan kalori harian Anda.</p>
        </div>

        <div class="card content-card">
            <div class="card-body p-4 p-md-5">
                <form id="bmrForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tinggi" class="form-label">Tinggi Badan (cm)</label>
                            <input type="number" class="form-control form-control-lg" id="tinggi" placeholder="165" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="berat" class="form-label">Berat Badan (kg)</label>
                            <input type="number" class="form-control form-control-lg" id="berat" placeholder="60" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="usia" class="form-label">Usia (tahun)</label>
                            <input type="number" class="form-control form-control-lg" id="usia" placeholder="25" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jenis Kelamin</label>
                            <div class="d-flex pt-2">
                                <div class="form-check me-4">
                                    <input class="form-check-input" type="radio" name="jenisKelamin" id="pria" value="pria" required>
                                    <label class="form-check-label" for="pria">Pria</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenisKelamin" id="wanita" value="wanita">
                                    <label class="form-check-label" for="wanita">Wanita</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="levelAktivitas" class="form-label">Level Aktivitas Harian</label>
                        <select class="form-select form-select-lg" id="levelAktivitas" required>
                            <option value="" disabled selected>Pilih level aktivitas...</option>
                            <option value="1.2">Jarang (Sedikit/tidak ada olahraga)</option>
                            <option value="1.375">Ringan (Olahraga ringan 1-3x/minggu)</option>
                            <option value="1.55">Sedang (Olahraga sedang 3-5x/minggu)</option>
                            <option value="1.725">Aktif (Olahraga berat 6-7x/minggu)</option>
                            <option value="1.9">Sangat Aktif (Pekerja fisik/atlet)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-hitung w-100 fs-5">Hitung Kebutuhan Kalori</button>
                </form>

                <div id="hasilBMR" class="mt-5 text-center">
                    </div>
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
            <form method="post" action="../account/register_process.php" id="registrationForm">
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
document.getElementById('bmrForm').addEventListener('submit', function(event) {
    event.preventDefault(); // Mencegah form submit
    
    // Ambil nilai dari input
    const tinggi = parseFloat(document.getElementById('tinggi').value);
    const berat = parseFloat(document.getElementById('berat').value);
    const usia = parseFloat(document.getElementById('usia').value);
    const jenisKelamin = document.querySelector('input[name="jenisKelamin"]:checked');
    const levelAktivitas = parseFloat(document.getElementById('levelAktivitas').value);
    const hasilDiv = document.getElementById('hasilBMR');

    // Validasi input
    if (!tinggi || !berat || !usia || !jenisKelamin || !levelAktivitas) {
        hasilDiv.innerHTML = `
            <div class="alert alert-danger">
                Harap isi semua data dengan lengkap.
            </div>
        `;
        hasilDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    let bmr = 0;
    // Hitung BMR menggunakan Mifflin-St Jeor Equation
    if (jenisKelamin.value === 'pria') {
        bmr = (10 * berat) + (6.25 * tinggi) - (5 * usia) + 5;
    } else { // wanita
        bmr = (10 * berat) + (6.25 * tinggi) - (5 * usia) - 161;
    }
    
    // Hitung TDEE (Total Daily Energy Expenditure)
    const tdee = bmr * levelAktivitas;
    
    // Hitung target kalori
    const defisit = tdee - 500; // Untuk turun 0.5kg/minggu
    const surplus = tdee + 500; // Untuk naik 0.5kg/minggu
    
    // Tampilkan hasil
    hasilDiv.innerHTML = `
        <div class="alert alert-success text-start">
            <h4>Hasil Perhitungan Anda</h4>
            
            <p class_="bmr-result">
                Kebutuhan kalori basal (BMR) Anda adalah <strong>${bmr.toFixed(0)} kalori</strong>.
                <br><small>(Ini adalah kalori yang dibutuhkan tubuh Anda jika hanya beristirahat sepanjang hari).</small>
            </p>
            
            <p class="mt-3">
                Kebutuhan kalori harian (TDEE) Anda untuk <strong>menjaga berat badan</strong> adalah:
                <span class="tdee-result">${tdee.toFixed(0)} kalori/hari</span>
            </p>
            
            <div class="goal-section">
                <h5>Rekomendasi Kalori Harian:</h5>
                <ul class="list-unstyled mb-0">
                    <li><i class="bi bi-caret-right-fill text-danger"></i> <strong>Menurunkan Berat Badan</strong> (Defisit 500 kal): <strong>${defisit.toFixed(0)} kalori/hari</strong></li>
                    <li><i class="bi bi-caret-right-fill text-success"></i> <strong>Menjaga Berat Badan</strong> (Maintenance): <strong>${tdee.toFixed(0)} kalori/hari</strong></li>
                    <li><i class="bi bi-caret-right-fill text-primary"></i> <strong>Menambah Berat Badan</strong> (Surplus 500 kal): <strong>${surplus.toFixed(0)} kalori/hari</strong></li>
                </ul>
            </div>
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