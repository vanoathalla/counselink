<?php
session_start();
include 'koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$nama = $_SESSION['nama_panjang'];
$id_user = $_SESSION['id_user'];

// 1. Ambil data profil user dari database
$stmt = $conn->prepare("SELECT username, email, created_at FROM users WHERE id_user = ?");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2. Ambil data riwayat aktivitas dari database (INTEGRASI BARU)
$query_riwayat = "
    SELECT s.id_sesi, s.tipe_konselor, s.created_at, s.status,
    COALESCE(d.nama, p.nama, t.nama, h.nama) AS nama_konselor
    FROM sesi_konsultasi s
    LEFT JOIN dokter d ON s.tipe_konselor = 'dokter' AND s.id_konselor = d.id_dokter
    LEFT JOIN psikolog p ON s.tipe_konselor = 'psikolog' AND s.id_konselor = p.id_psikolog
    LEFT JOIN trainer t ON s.tipe_konselor = 'trainer' AND s.id_konselor = t.id_trainer
    LEFT JOIN pengacara h ON s.tipe_konselor = 'pengacara' AND s.id_konselor = h.id_pengacara
    WHERE s.id_user = ?
    ORDER BY s.created_at DESC
";
$stmt = $conn->prepare($query_riwayat);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result_riwayat = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Counselink</title>
  
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  
  <style>
    /* [SAMA] Menggunakan semua CSS dari template Counselink */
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

    /* === [BARU] Gaya Konten Dashboard === */
    .content-container {
        max-width: 960px; 
        margin: 40px auto;
    }
    .content-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
        border: none;
        height: 100%; 
    }
    
    .service-section {
        background-color: #fff;
        border-radius: 18px;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
    }
    .service-card {
      background: #f8f9fa; 
      border-radius: 18px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
      transition: 0.3s;
      cursor: pointer;
      padding: 35px 20px;
      height: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }
    .service-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 8px 22px rgba(0,0,0,0.12);
    }
    .service-card i {
      font-size: 3rem; 
      color: #36A6DB; 
      margin-bottom: 15px;
    }
    .service-card h5 {
        font-weight: 700;
        color: #333;
    }

    /* [BARU] Gaya Alur Konsultasi */
    .alur-section {
      background-color: #fff;
      padding: 60px 20px;
      border-radius: 16px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }
    .alur-step { 
        text-align: center; 
        padding: 10px; 
        transition: transform 0.3s ease; 
    }
    .alur-circle {
      width: 60px;
      height: 60px;
      background-color: #7DC534; 
      color: white;
      font-size: 1.5rem;
      font-weight: 700;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 15px;
      transition: transform 0.3s ease, background-color 0.3s ease;
    }
    .alur-step:hover {
        transform: translateY(-6px); 
    }
    .alur-step:hover .alur-circle {
        transform: scale(1.1); 
        background-color: #36A6DB; 
    }
    .alur-step h6 {
      color: #36A6DB; 
      font-weight: 700;
    }
    .alur-step p { font-size: 0.9rem; color: #555; }
    .text-counselink-primary { color: #36A6DB; } 
    .text-counselink-secondary { color: #7DC534; } 

    /* [SAMA] Gaya Modal */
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

    /* [SAMA] Gaya Footer */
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
    .counselink-footer .footer-brand { display: flex; align-items: center; margin-bottom: 20px; }
    .counselink-footer .footer-logo { height: 40px; margin-right: 12px; }
    .counselink-footer .footer-brand-text { font-size: 1.5rem; font-weight: 700; color: #FFFFFF; }
    .counselink-footer .contact-info li { margin-bottom: 10px; display: flex; align-items: center; }
    .counselink-footer .contact-info i { color: #FFFFFF; margin-right: 10px; font-size: 1.2rem; }
    .counselink-footer h5 { font-weight: 700; color: #FFFFFF; margin-bottom: 20px; font-size: 1.1rem; }
    .counselink-footer a { color: #e0f7fa; text-decoration: none; transition: color 0.3s ease; }
    .counselink-footer .list-unstyled li a:hover { color: #FFFFFF; text-decoration: underline; }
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
            <li><a class="dropdown-item" href="beranda/cek_kecemasan.php">Cek Tingkat Kecemasan</a></li>
          </ul>
        </li>
      </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><span class="navbar-text me-3 text-white">👋 Hai, <strong><?php echo htmlspecialchars($nama); ?></strong></span></li>
        <li class="nav-item"><a href="home.php" class="nav-link active">Dashboard</a></li>         
        <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</a>

      </ul>
    </div>
  </div>
</nav>

<main class="flex-grow-1">
  <div class="container content-container text-center">
    <h1 class="fw-bold">Selamat Datang, <?php echo htmlspecialchars(explode(' ', $nama)[0]); ?>!</h1>
    <p class="fs-4 text-muted">Siap untuk memulai hari yang lebih sehat? Pilih layanan di bawah ini.</p>
  </div>

  <section class="container content-container service-section p-4 p-md-5" id="layanan">
    <h2 class="fw-bold mb-5 text-center">Pilih Layanan Konsultasi</h2>
    <div class="row g-4">
      <div class="col-md-3 col-6">
        <a href="bidang/kesehatan/kesehatan.php" style="text-decoration:none;color:inherit;">
          <div class="service-card">
            <i class="bi bi-heart-pulse"></i>
            <h5>Kesehatan</h5>
          </div>
        </a>
      </div>
      <div class="col-md-3 col-6">
        <a href="bidang/psikologi/psikologi.php" style="text-decoration:none;color:inherit;">
          <div class="service-card">
            <i class="bi bi-emoji-smile"></i>
            <h5>Psikologi</h5>
          </div>
        </a>
      </div>
      <div class="col-md-3 col-6">
        <a href="bidang/kebugaran/kebugaran.php" style="text-decoration:none;color:inherit;">
          <div class="service-card">
            <i class="bi bi-bicycle"></i>
            <h5>Kebugaran</h5>
          </div>
        </a>
      </div>
      <div class="col-md-3 col-6">
        <a href="bidang/hukum/hukum.php" style="text-decoration:none;color:inherit;">
          <div class="service-card">
            <i class="bi bi-bank"></i>
            <h5>Hukum</h5>
          </div>
        </a>
      </div>
    </div>
  </section>

  <section class="container content-container alur-section">
    <h2 class="fw-bold text-center mb-5">Bagaimana Cara Kerjanya?</h2>
    <div class="row g-3 justify-content-center">
      <div class="col-6 col-md alur-step">
        <div class="alur-circle">1</div>
        <h6>Pilih Bidang</h6>
        <p>Tentukan bidang konsultasi yang kamu butuhkan.</p>
      </div>
      <div class="col-6 col-md alur-step">
        <div class="alur-circle">2</div>
        <h6>Pilih Konselor</h6>
        <p>Pilih ahli profesional sesuai keahlian mereka.</p>
      </div>
      <div class="col-6 col-md alur-step">
        <div class="alur-circle">3</div>
        <h6>Pilih Jadwal</h6>
        <p>Atur waktu konsultasi sesuai jadwal yang tersedia.</p>
      </div>
      <div class="col-6 col-md alur-step">
        <div class="alur-circle">4</div>
        <h6>Pembayaran</h6>
        <p>Selesaikan pembayaran dengan aman dan mudah.</p>
      </div>
      <div class="col-6 col-md alur-step">
        <div class="alur-circle">5</div>
        <h6>Mulai Sesi</h6>
        <p>Mulai sesi konsultasi online dari mana saja.</p>
      </div>
    </div>
  </section>
</main>

   <section class="container content-container">
    <h2 class="fw-bold mb-4 text-center">Dashboard Saya</h2>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="card content-card p-4">
          <h5 class="fw-bold text-counselink-primary mb-3">👤 Profil Pengguna</h5>
          <p class="mb-2"><strong>Nama:</strong> <?php echo htmlspecialchars($nama); ?></p>
          <p class="mb-2"><strong>Username:</strong> <?php echo htmlspecialchars($userData['username'] ?? '-'); ?></p>
          <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($userData['email'] ?? '-'); ?></p>
          <p class="mb-0"><strong>Bergabung:</strong> <?php echo isset($userData['created_at']) ? htmlspecialchars(date("d M Y", strtotime($userData['created_at']))) : '-'; ?></p>
        </div>
      </div>

      <div class="col-md-8">
        <div class="card content-card p-4">
          <h5 class="fw-bold text-counselink-primary mb-3">💬 Riwayat Konsultasi & Chat</h5>
          
          <?php if ($result_riwayat->num_rows > 0): ?>
              <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th>Tanggal</th>
                        <th>Konselor</th>
                        <th>Status</th>
                        <th>Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php while ($row = $result_riwayat->fetch_assoc()): ?>
                        <tr>
                          <td><?php echo htmlspecialchars(date("d M Y", strtotime($row['created_at']))); ?></td>
                          <td><?php echo htmlspecialchars($row['nama_konselor']); ?></td>
                          <td>
                              <?php if ($row['status'] == 'aktif'): ?>
                                  <span class="badge bg-success">Aktif</span>
                              <?php else: ?>
                                  <span class="badge bg-secondary">Selesai</span>
                              <?php endif; ?>
                          </td>
                          <td>
                              <a href="konselor/chat_room.php?id_sesi=<?php echo $row['id_sesi']; ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                                  Chat <i class="bi bi-arrow-right"></i>
                              </a>
                          </td>
                        </tr>
                      <?php endwhile; ?>
                    </tbody>
                  </table>
              </div>
          <?php else: ?>
              <div class="text-center py-4">
                  <i class="bi bi-chat-text text-muted fs-1"></i>
                  <p class="text-muted mt-2">Belum ada riwayat konsultasi. Mulai konsultasi sekarang!</p>
                  <a href="#layanan" class="btn btn-sm btn-counselink">Pilih Layanan</a>
              </div>
          <?php endif; ?>
          
        </div>
      </div>
    </div>
  </section>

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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Navbar Hide on Scroll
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
</script>

</body>
</html>