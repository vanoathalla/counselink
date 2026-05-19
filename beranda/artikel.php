<?php
session_start();
include '../koneksi.php'; // Sertakan koneksi di atas

// [BLOK PHP ANDA - TIDAK DIUBAH]
// BLOK INI HANYA UNTUK MENANGANI REQUEST AJAX DARI JAVASCRIPT
if (isset($_GET['action']) && $_GET['action'] == 'load') {
    
    // Pastikan koneksi.php sudah di-include di atas
    if (!isset($conn) || $conn->connect_error) {
        // Jika koneksi gagal, buat ulang
        include '../koneksi.php';
        if ($conn->connect_error) {
            die("Koneksi gagal saat AJAX: " . $conn->connect_error);
        }
    }

    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 8;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $search = isset($_GET['search']) ? $_GET['search'] : '';

    $sql = "SELECT * FROM articles";
    $params = [];
    $types = "";

    if (!empty($search)) {
        $search_query = "%" . $search . "%";
        $sql .= " WHERE title LIKE ? OR category LIKE ? OR description LIKE ?";
        $params[] = $search_query;
        $params[] = $search_query;
        $params[] = $search_query;
        $types .= "sss";
    }

    $sql .= " ORDER BY id_artikel ASC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= "ii";

    $stmt = $conn->prepare($sql);
    
    if (count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    $output = "";
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // HTML Card ini akan ditata oleh CSS baru di <head>
            $output .= '
            <div class="col-lg-3 col-md-6 article-item" style="display: block;">
                <div class="card article-card h-100">
                    <a href="' . htmlspecialchars($row['link']) . '" target="_blank" rel="noopener noreferrer">
                        <img src="' . htmlspecialchars($row['image']) . '" class="article-card-img-top" alt="Gambar Artikel: ' . htmlspecialchars($row['title']) . '">
                    </a>
                    <div class="card-body article-card-body">
                        <div>
                            <span class="article-category">' . htmlspecialchars($row['category']) . '</span>
                        </div>
                        <a href="' . htmlspecialchars($row['link']) . '" target="_blank" rel="noopener noreferrer" class="article-card-title stretched-link">
                            ' . htmlspecialchars($row['title']) . '
                        </a>
                        <p class="card-text mt-2">' . htmlspecialchars($row['description']) . '</p>
                    </div>
                </div>
            </div>';
        }
    }
    
    $stmt->close();
    $conn->close();
    
    echo $output;
    exit; // Hentikan eksekusi script setelah mengirim data
}
// JIKA BUKAN REQUEST AJAX, LANJUTKAN RENDER HALAMAN HTML DI BAWAH
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Artikel & Wawasan - Counselink</title>
  
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  
  <style>
    /* [DIUBAH] CSS Lengkap dari Template Counselink */
    body { 
        font-family: 'Josefin Sans', sans-serif; 
        color: #333; 
        background-color: #f8f9fa; /* Latar belakang halaman artikel */
    }

    /* === [DIUBAH] Gaya Navbar Counselink === */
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

    /* === [DIPERTAHANKAN] Gaya Halaman Artikel (Animasi Hover) === */
    .article-header {
        background-color: #ffffff; /* Ubah jadi putih agar lebih bersih */
        padding: 40px 0;
        border-bottom: 1px solid #dee2e6;
    }
    .article-header h1 {
        color: #36A6DB; /* Warna Biru Counselink */
    }
    /* [DIUBAH] Penyesuaian Tombol & Input Search */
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
    .form-control:focus {
        border-color: #36A6DB;
        box-shadow: 0 0 0 0.25rem rgba(54, 166, 219, 0.25);
    }

    .article-card {
        border: none; /* Hapus border */
        border-radius: 18px; /* Samakan dengan kartu lain */
        overflow: hidden;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1); /* Samakan shadow */
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .article-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15); /* Perjelas shadow */
    }
    .article-card-img-top {
        height: 200px;
        object-fit: cover;
    }
    .article-card-body {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    .article-category {
        font-size: 0.8rem;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 50px;
        background-color: #e0f7fa; /* Sesuai tema biru */
        color: #008AAD; /* Sesuai tema biru */
        display: inline-block;
        margin-bottom: 10px;
    }
    .article-card-title {
        font-weight: 700;
        color: #333;
        text-decoration: none;
        font-size: 1.1rem;
        flex-grow: 1; /* Biarkan judul mengisi ruang */
    }
    .article-card-title:hover {
        color: #36A6DB; /* Warna biru Counselink */
    }
    .article-card .card-text {
        font-size: 0.9rem;
        color: #6c757d;
        display: -webkit-box;
        -webkit-line-clamp: 2; /* Batasi 2 baris */
        line-clamp: 3;  
        -webkit-box-orient: vertical;  
        overflow: hidden;
    }
    #loadMoreBtn {
        font-weight: 700;
        border-radius: 50px;
        padding: 10px 30px;
        /* Menggunakan style yg sama dgn tombol search */
        background: linear-gradient(90deg, #7DC534, #36A6DB);
        border: none;
        color: white;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    #loadMoreBtn:hover {
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 90, 113, 0.3);
    }
    .article-item {
        display: none; /* JavaScript akan menampilkannya */
    }

    /* [BARU] CSS untuk Modal Counselink */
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

    /* === [DIUBAH] Gaya Footer Counselink === */
    .counselink-footer {
        background: linear-gradient(90deg, #00bfa5, #00c6ff);
        color: #ffffffff;
        padding-top: 80px;
        padding-bottom: 30px;
        position: relative;
        margin-top: 60px; /* Jarak dari konten */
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
    <a class="navbar-brand" href="../index.php">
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
          <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</a>
        <?php else: ?>
          <li class="nav-item"> <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#loginModal">Login</a> </li>
          <li class="nav-item ms-2"> <a href="#" class="btn btn-daftar" data-bs-toggle="modal" data-bs-target="#registerModal">Daftar</a> </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main style="flex-grow: 1;">
    <section class="article-header">
        <div class="container">
            
            <h1 class="fw-bold mb-4">Artikel & Wawasan</h1>
                        <div class="input-group input-group-lg">
                <input type="text" class="form-control" placeholder="Cari artikel berdasarkan judul, kategori, topik..." id="searchInput">
                <button class="btn btn-counselink" type="button" id="searchButton"><i class="bi bi-search me-2"></i>Cari</button>
            </div>
        </div>
    </section>

    <div class="container py-5">
        <div class="row g-4" id="article-grid">
                        <div class="col-12 text-center" id="initial-loader">
                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 fs-5 text-muted">Memuat artikel...</p>
            </div>
        </div>

        <div class="text-center mt-5">
                        <button class="btn btn-lg" id="loadMoreBtn" style="display: none;">Muat Artikel Lainnya</button>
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

          <a href="../account/logout.php"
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

<footer class="counselink-footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 col-md-6 mb-4">
                <div class="footer-brand">
                    <img src="../images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="footer-logo">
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
                    <li><a href="../bidang/psikologi/psikologi.php">Psikologi</a></li>
                    <li><a href="../bidang/kesehatan/kesehatan.php">Kesehatan</a></li>
                    <li><a href="../bidang/kebugaran/kebugaran.php">Kebugaran</a></li>
                    <li><a href="../bidang/hukum/hukum.php">Hukum</a></li>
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
    document.addEventListener("DOMContentLoaded", function() {
        const articleGrid = document.getElementById('article-grid');
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        const searchInput = document.getElementById('searchInput');
        const searchButton = document.getElementById('searchButton');
        const initialLoader = document.getElementById('initial-loader');
        
        let offset = 0;
        const itemsPerLoad = 8;
        let isFetching = false; 

        async function loadArticles(isSearch = false) {
            if (isFetching) return;
            isFetching = true;
            
            if (isSearch) {
                offset = 0; 
                articleGrid.innerHTML = ''; // Kosongkan grid untuk hasil pencarian baru
            }

            const query = searchInput.value;
            
            if (offset === 0 && initialLoader) initialLoader.style.display = 'block';
            loadMoreBtn.disabled = true;
            
            try {
                // Panggil file ini sendiri, tapi dengan parameter 'action=load'
                const response = await fetch(`artikel.php?action=load&limit=${itemsPerLoad}&offset=${offset}&search=${encodeURIComponent(query)}`);
                const newArticlesHTML = await response.text();
                
                if (initialLoader) initialLoader.style.display = 'none';

                if (newArticlesHTML.trim() !== "") {
                    articleGrid.insertAdjacentHTML('beforeend', newArticlesHTML);
                    offset += itemsPerLoad;
                    loadMoreBtn.style.display = 'inline-block';
                } else {
                    loadMoreBtn.style.display = 'none';
                    if (isSearch && offset === 0) {
                        articleGrid.innerHTML = '<p class="text-center col-12">Artikel tidak ditemukan.</p>';
                    }
                }
            } catch (error) {
                console.error('Error fetching articles:', error);
                if (initialLoader) initialLoader.style.display = 'none';
                articleGrid.innerHTML = '<p class="text-center col-12 text-danger">Gagal memuat artikel.</p>';
            } finally {
                isFetching = false;
                loadMoreBtn.disabled = false;
            }
        }

        // Event listener
        loadMoreBtn.addEventListener('click', () => loadArticles(false));
        searchButton.addEventListener('click', () => loadArticles(true));
        searchInput.addEventListener('keyup', function(event) {
            if (event.key === 'Enter') {
                loadArticles(true);
            }
        });

        // Muat 8 artikel pertama saat halaman dibuka
        loadArticles();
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