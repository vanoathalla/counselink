<?php
// kesehatan.php
session_start();
include '../../koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['login'])) {
    header("Location: ../../index.php");
    exit;
}

$nama = isset($_SESSION['nama_panjang']) ? $_SESSION['nama_panjang'] : $_SESSION['username'] ?? 'Pengguna';

// [LOGIKA PHP ANDA - TIDAK DIUBAH]
// Ambil nilai filter & search
$filter_spesialis = isset($_GET['spesialis']) ? trim($_GET['spesialis']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Query dinamis
$sqlBase = "SELECT * FROM dokter WHERE 1=1";
$params = [];
$types = "";

// Filter spesialis
if ($filter_spesialis !== '') {
    $sqlBase .= " AND spesialisasi = ?";
    $params[] = $filter_spesialis;
    $types .= "s";
}

// Search nama
if ($search !== '') {
    $sqlBase .= " AND nama LIKE ?";
    $params[] = "%{$search}%";
    $types .= "s";
}

$sqlBase .= " ORDER BY spesialisasi, nama";

$stmt = $conn->prepare($sqlBase);
if ($stmt === false) {
    die("Query prepare error: " . htmlspecialchars($conn->error));
}

// Bind parameter
if (!empty($params)) {
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'bind' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Bidang Kesehatan - Counselink</title>
  <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  
  <style>
    /* [DIUBAH] CSS Lengkap dari Template Counselink */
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

    /* === [BARU] Gaya Halaman Ahli (di-refactor) === */
    .filter-box { 
        background:#fff; 
        padding: 24px; 
        border-radius:18px; 
        box-shadow: 0 6px 15px rgba(0,0,0,0.1); 
    }
    .form-control:focus, .form-select:focus {
        border-color: #36A6DB;
        box-shadow: 0 0 0 0.25rem rgba(54, 166, 219, 0.25);
    }
    .btn-counselink {
        background: linear-gradient(90deg, #7DC534, #36A6DB);
        border: none;
        color: white;
        font-weight: 700;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-counselink:hover {
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 90, 113, 0.3);
    }

    /* [DIUBAH & DIPERTAHANKAN] Gaya Kartu Ahli */
    /* Mengganti .doctor-card menjadi .card-ahli agar konsisten */
    .card-ahli { 
        border: none; 
        border-radius: 18px; /* Sesuai tema */
        background: #fff; 
        box-shadow: 0 6px 15px rgba(0,0,0,0.1); /* Sesuai tema */
        transition: transform .3s ease, box-shadow .3s ease; /* Sesuai tema */
        display:flex; 
        flex-direction:column; 
    }
    .card-ahli:hover { 
        transform: translateY(-6px); /* [DIPERTAHANKAN] Animasi hover Anda */
        box-shadow: 0 8px 20px rgba(0,0,0,0.12); /* Sesuai tema */
    }
    .card-ahli img { 
        width:100%; 
        height:200px; 
        object-fit:cover; 
        border-top-left-radius:18px; /* Sesuai tema */
        border-top-right-radius:18px; /* Sesuai tema */
    }
    /* Mengganti .doctor-body menjadi .card-body-ahli */
    .card-body-ahli { padding: 16px; flex:1; display: flex; flex-direction: column; }
    .card-body-ahli h5 { 
        color:#36A6DB; /* [DIUBAH] Warna Counselink */
        font-weight:700; 
        margin-bottom:6px; 
    }
    .card-body-ahli p { margin-bottom:6px; color:#555; font-size:0.95rem; }
    .card-body-ahli .deskripsi {
        font-size:0.9rem;
        flex-grow: 1; /* Dorong tombol ke bawah */
        display: -webkit-box;
        -webkit-line-clamp: 3; /* Batasi 3 baris */
        line-clamp: 3;  
        -webkit-box-orient: vertical;  
        overflow: hidden;
    }

    /* === Gaya Modal Counselink === */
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
    .modal-ui .btn-primary { background: linear-gradient(90deg, #008AAD, #005A71); border: none; border-radius: 50px; padding: 12px; font-weight: 700; transition: transform 0.2s, box-shadow 0.2s; }
    .modal-ui .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 90, 113, 0.3); }
    .modal-ui .modal-footer { border-top: none; }
    .form-content-wrapper { display: none; }
    .modal-loader { display: flex; justify-content: center; align-items: center; min-height: 200px; }
    .counselink-loader { display: flex; gap: 8px; }
    .counselink-loader div { width: 12px; height: 12px; background-color: #008AAD; border-radius: 50%; animation: pulse 1.4s infinite ease-in-out both; }
    .counselink-loader .dot-1 { animation-delay: -0.32s; }
    .counselink-loader .dot-2 { animation-delay: -0.16s; }
    @keyframes pulse { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1.0); } }

    /* === Gaya Footer Counselink === */
    .counselink-footer {
        background: linear-gradient(90deg, #00bfa5, #00c6ff);
        color: #ffffffff;
        padding-top: 80px;
        padding-bottom: 30px;
        position: relative;
        margin-top: 60px;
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
<body style="display: flex; flex-direction: column; min-height: 100vh;">

<nav class="navbar navbar-expand-lg navbar-light navbar-counselink sticky-top">
  <div class="container-fluid px-5">
    <a class="navbar-brand" href="../../index.php">
      <img src="../../images/LOGO_CL_NOBG.png" alt="Counselink Logo">
      <span class="brand-text">Counselink</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-center">
        <li class="nav-item"> <a class="nav-link" href="../../beranda/artikel.php">Artikel & Wawasan</a> </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Asesmen Diri
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="../../beranda/penghitung_bmi.php">Penghitung BMI</a></li>
            <li><a class="dropdown-item" href="../../beranda/cek_stres.php">Tes Tingkat Stres</a></li>
            <li><a class="dropdown-item" href="../../beranda/kalkulator_kalori.php">Kalkulator Kalori (BMR)</a></li>
            <li><a class="dropdown-item" href="../../beranda/kalkulator_tidur.php">Kalkulator Kualitas Tidur</a></li>
            <li><a class="dropdown-item" href="../../beranda/cek_kecemasan.php">Cek Tingkat Kecemasan</a></li>
          </ul>
        </li>
      </ul>
      <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><span class="navbar-text me-3 text-white">👋 Hai, <strong><?php echo htmlspecialchars($nama); ?></strong></span></li>
        <li class="nav-item"><a href="../../home.php" class="nav-link">Dashboard</a></li> 
        <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</a>
      </ul>
    </div>
  </div>
</nav>
  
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

          <a href="../../account/logout.php"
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

<main class="container mt-5" style="flex-grow: 1;">

    <div class="text-center mb-5">
    <h2 class="fw-bold" style="color: #36A6DB;">Bidang Kesehatan</h2>
    <p class="fs-5 text-muted">Pilih dokter sesuai kebutuhan — gunakan filter atau pencarian untuk menemukan spesialis yang tepat.</p>
  </div>

    <div class="filter-box mb-4">
    <form method="GET" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label fw-bold">Filter Spesialisasi</label>
        <select name="spesialis" class="form-select">
          <option value="">Semua Spesialisasi</option>
          <?php
            // [LOGIKA ANDA - DIPERTAHANKAN]
          $spesialis_list = [
            'Dokter Umum','Dokter Kulit','Dokter Gigi','Dokter Anak','Dokter Penyakit Dalam',
            'Dokter Saraf','Dokter Kandungan','Dokter THT','Dokter Mata','Dokter Jantung'
          ];
          foreach ($spesialis_list as $sp) {
            $sel = ($filter_spesialis === $sp) ? 'selected' : '';
            echo "<option value=\"" . htmlspecialchars($sp) . "\" $sel>" . htmlspecialchars($sp) . "</option>";
          }
          ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label fw-bold">Cari Nama Dokter</label>
        <input type="text" name="search" class="form-control" placeholder="Masukkan nama dokter..." value="<?php echo htmlspecialchars($search); ?>">
      </div>

      <div class="col-md-2 d-grid gap-2">
                <button type="submit" class="btn btn-counselink">Cari</button>
        <a href="kesehatan.php" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>

    <div class="row g-4">
    <?php if ($result && $result->num_rows > 0): ?>
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 d-flex">
                    <div class="card-ahli w-100"> 
            <?php
  $fotoPath = '../../images/dokter/' . ($row['foto'] ?: 'default.png');
  
  if (!file_exists($fotoPath) || empty($row['foto'])) { 
      $fotoPath = '../../images/dokter/default.png'; 
  }
?>
            <img src="<?php echo htmlspecialchars($fotoPath); ?>" alt="<?php echo htmlspecialchars($row['nama']); ?>">

              <div class="card-body-ahli">
  <h5><?php echo htmlspecialchars($row['nama']); ?></h5>
  <p><strong>Spesialis:</strong> <?php echo htmlspecialchars($row['spesialisasi']); ?></p>
  <p><strong>Pengalaman:</strong> <?php echo htmlspecialchars($row['pengalaman']); ?></p>
  <p class="text-muted deskripsi"><?php echo htmlspecialchars(mb_strimwidth($row['deskripsi'], 0, 120, '...')); ?></p>

  <div class="mb-2 fw-bold h5" style="color: #36A6DB;">
      <i class="bi bi-tag-fill me-1"></i> 
      Rp <?php echo number_format($row['harga_konsultasi'], 0, ',', '.'); ?>
  </div>

  <div class="d-flex justify-content-between align-items-center mt-2">
    
    <a href="../../pembayaran.php?kategori=dokter&id=<?php echo (int)$row['id_dokter']; ?>" class="btn btn-sm btn-counselink">
      <i class="bi bi-chat-dots-fill me-1"></i> Chat
    </a>
  </div>
</div>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="col-12">
        <div class="p-4 text-center bg-white rounded-3 shadow-sm">
          <h5 class="mb-2">Tidak ada dokter ditemukan</h5>
          <p class="mb-0 text-muted">Coba ubah kata kunci pencarian atau pilih spesialisasi lain.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>

<footer class="counselink-footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 col-md-6 mb-4">
                <div class="footer-brand">
                    <img src="../../images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="footer-logo">
                    <span class="footer-brand-text">Counselink</span>
                </div>
                <ul class="list-unstyled contact-info">
                  <li><i class="bi bi-envelope-fill"></i><a href="mailto:helpcounselink@gmail.com">helpcounselink@gmail.com</a></li>
                    <li><i class="bi bi-telephone-fill"></i><span>08123456789</span></li>
                </ul>
        </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <h5>Layanan</h5>
                <ul class="list-unstyled">
                   <li><a href="../psikologi/psikologi.php">Psikologi</a></li>
                    <li><a href="../kesehatan/kesehatan.php">Kesehatan</a></li>
                    <li><a href="../kebugaran/kebugaran.php">Kebugaran</a></li>
                    <li><a href="../hukum/hukum.php">Hukum</a></li>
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
            <p>&copy; <?php echo date('Y'); ?> Counselink. All rights reserved.</p>
        </div>
    </div>
</footer>

<div class="modal fade modal-ui" id="loginModal" tabindex="-1"> ... </div>
<div class="modal fade modal-ui" id="registerModal" tabindex="-1"> ... </div>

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

// Modal Loader Animation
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
</script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>