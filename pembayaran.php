<?php
session_start();
include 'koneksi.php';

// [LOGIKA PHP ANDA - TIDAK DIUBAH]
// Pastikan user login
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit();
}

// Ambil parameter kategori & id
$kategori = $_GET['kategori'] ?? '';
$id = $_GET['id'] ?? '';

if (empty($kategori) || empty($id)) {
    die("Data tidak ditemukan. Pastikan URL berisi kategori dan id.");
}

// Mapping tabel dan kolom id
$allowed = [
    'dokter' => 'id_dokter',
    'pengacara' => 'id_pengacara',
    'psikolog' => 'id_psikolog',
    'trainer' => 'id_trainer'
];

if (!array_key_exists($kategori, $allowed)) {
    die("Kategori tidak valid.");
}

$id_col = $allowed[$kategori];

// Ambil data profesional
$stmt = $conn->prepare("SELECT * FROM $kategori WHERE $id_col = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$data = $res->fetch_assoc();
$stmt->close();

if (!$data) {
    die("Data tidak ditemukan di tabel $kategori.");
}

$nama_user = $_SESSION['nama_panjang'] ?? $_SESSION['username'] ?? 'Pengguna';



// Gunakan total awal tanpa mengubah nilainya
$total_bayar = $data['harga_konsultasi'] ?? 28000;;

// Hitung 90% dan 10% untuk rincian
$harga_profesional = $total_bayar * 0.9;
$biaya_layanan     = $total_bayar * 0.1;
$biaya_tambahan    = 0; 


// Metode pembayaran lengkap
$payment_methods = [
    'bca' => ['label'=>'Bank BCA','account'=>'1234-5678-901','logo'=>'images/BCA.png'],
    'bri' => ['label'=>'Bank BRI','account'=>'1100-2200-330','logo'=>'images/BRI.png'],
    'mandiri' => ['label'=>'Bank Mandiri','account'=>'9000-8000-700','logo'=>'images/mandiri.png'],
    'bni' => ['label'=>'Bank BNI','account'=>'1122-3344-5566','logo'=>'images/BNI.png'],
    'seabank' => ['label'=>'SeaBank','account'=>'9090-8080-7070','logo'=>'images/seabank.png'],
    'gopay' => ['label'=>'GoPay','account'=>'0812-3456-7890 (GoPay ID)','logo'=>'images/gopay.png'],
    'ovo' => ['label'=>'OVO','account'=>'0813-9876-5432 (OVO ID)','logo'=>'images/ovo.png'],
    'dana' => ['label'=>'Dana','account'=>'0814-5555-6666 (Dana ID)','logo'=>'images/dana.png'],
];

// --- LOGIKA PHP UNTUK MEMBUAT SESI CHAT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi'])) {
    $metode = $_POST['metode'] ?? '';
    $jumlah = (int) $total_bayar;
    $status = 'Berhasil';
    $tanggal = date('Y-m-d H:i:s');

    // 1. Simpan ke tabel pembayaran
    $stmt = $conn->prepare("INSERT INTO pembayaran (id_user, bidang, id_bidang, metode, jumlah, status, tanggal) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param("isissss", $_SESSION['id_user'], $kategori, $id, $metode, $jumlah, $status, $tanggal);
    $stmt->execute();
    $stmt->close();

    // 2. Buat Sesi Konsultasi Otomatis (Agar bisa chat)
    // Cek dulu apakah sudah ada sesi aktif biar tidak duplikat
    $stmt_cek = $conn->prepare("SELECT id_sesi FROM sesi_konsultasi WHERE id_user = ? AND id_konselor = ? AND tipe_konselor = ? AND status = 'aktif'");
    $stmt_cek->bind_param("iis", $_SESSION['id_user'], $id, $kategori);
    $stmt_cek->execute();
    $cek_sesi = $stmt_cek->get_result();
    
    if ($cek_sesi->num_rows == 0) {
        $stmt_cek->close();
        $stmt_sesi = $conn->prepare("INSERT INTO sesi_konsultasi (id_user, id_konselor, tipe_konselor, status) VALUES (?, ?, ?, 'aktif')");
        $stmt_sesi->bind_param("iis", $_SESSION['id_user'], $id, $kategori);
        $stmt_sesi->execute();
        $id_sesi_baru = $stmt_sesi->insert_id;
        $stmt_sesi->close();
        
        // Redirect ke Chat Room
        header("Location: konselor/chat_room.php?id_sesi=" . $id_sesi_baru);
        exit();
    } else {
        // Jika sudah ada sesi, pakai yang itu
        $data_sesi = $cek_sesi->fetch_assoc();
        $stmt_cek->close();
        header("Location: konselor/chat_room.php?id_sesi=" . $data_sesi['id_sesi']);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pembayaran - <?php echo htmlspecialchars($data['nama']); ?> - Counselink</title>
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

    /* === [BARU] Gaya Halaman Pembayaran === */
    .content-container {
        max-width: 850px; /* Lebar dari kode asli Anda */
        margin: 40px auto;
    }
    .content-card {
        background: #fff;
        border-radius: 18px; /* Sesuai tema */
        box-shadow: 0 6px 15px rgba(0,0,0,0.1); /* Sesuai tema */
        border: none;
    }

    .profesional-info { display:flex; gap:20px; align-items:center; margin-bottom:18px; }
    .profesional-info img { width:110px; height:110px; border-radius:10px; object-fit:cover; }
    .profesional-detail h2 { 
        color:#36A6DB; /* Warna Counselink */
        font-weight:700; 
        margin:0; 
    }
    
    .card-biaya { border:none; background:#fafafa; border-radius:10px; padding:16px; margin-bottom:16px; }
    .list-biaya li { display:flex; justify-content:space-between; border-bottom:1px solid #eee; padding:8px 0; font-size: 1.1rem; }
    .total-line { display:flex; justify-content:space-between; font-weight:700; margin-top:10px; font-size:1.2rem; }
    
    .methods { display:flex; flex-wrap:wrap; gap:10px; margin-top:12px; }
    .method { 
        flex:1 1 48%; 
        background:#fff; 
        border:1px solid #eee; 
        border-radius:10px; /* Sesuai tema */
        padding:10px; 
        display:flex; 
        align-items:center; 
        gap:12px; 
        cursor:pointer; 
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .method:has(input:checked) {
        border-color: #36A6DB;
        box-shadow: 0 0 0 2px rgba(54, 166, 219, 0.25);
    }
    .method img { width:60px; height:34px; object-fit:contain; }
    
    .copy-btn { 
        background:#f0f0f0; 
        border:1px solid #ddd; 
        padding:5px 10px; 
        border-radius:6px; 
        cursor:pointer; 
        font-size:0.9rem;
        transition: background-color 0.2s ease;
    }
    .copy-btn:hover { background-color: #e0e0e0; }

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

    /* [DIPERTAHANKAN] Animasi Overlay & Popup */
    .overlay { position:fixed; inset:0; background:rgba(0,0,0,0.6); display:none; align-items:center; justify-content:center; z-index:9999; }
    .popup { background:#fff; border-radius:10px; padding:24px; width:320px; text-align:center; box-shadow:0 8px 25px rgba(0,0,0,0.2); }
    .spinner { 
        width:50px; 
        height:50px; 
        border:6px solid #f3f3f3; 
        border-top-color:#36A6DB; /* Warna Counselink */
        border-radius:50%; 
        margin:0 auto 16px; 
        animation:spin 1s linear infinite; 
    }
    @keyframes spin { to { transform:rotate(360deg); } }

    /* === Gaya Modal Counselink === */
    .modal-ui .modal-content { border-radius: 15px; border: none; position: relative; overflow: visible; }
    /* ... (CSS Modal lainnya disembunyikan agar ringkas, tapi ada di template) ... */
    .counselink-loader div { width: 12px; height: 12px; background-color: #008AAD; /* ... */ }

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
<body style="display: flex; flex-direction: column; min-height: 100vh;">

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
        <li class="nav-item"><span class="navbar-text me-3 text-white">👋 Hai, <strong><?php echo htmlspecialchars($nama_user); ?></strong></span></li>
        <li class="nav-item"><a href="home.php" class="nav-link">Dashboard</a></li> 
        <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#logoutModal">Logout</a>
      </ul>
    </div>
  </div>
</nav>

<main class="container content-container" style="flex-grow: 1;">
  <div class="content-card p-4 p-md-5">
    
    <div class="profesional-info">
        <?php 
        $foto_dir = 'images/' . $kategori . '/';
        $foto = !empty($data['foto']) ? $foto_dir . $data['foto'] : '';
        if (empty($foto) || !file_exists($foto)) {
            $foto = 'images/LOGO_CL_NOBG.png'; // fallback ke logo
        }
        ?>
        <img src="<?php echo htmlspecialchars($foto); ?>" alt="<?php echo htmlspecialchars($data['nama']); ?>">
        <div class="profesional-detail">
          <h2><?php echo htmlspecialchars($data['nama']); ?></h2>
          <p class="fs-5 text-muted"><?php echo htmlspecialchars($data['spesialisasi'] ?? ''); ?></p>
          
        </div>
      </div>
    
    <hr class="my-4">

    <h4 class="fw-bold mb-3">Rincian Pembayaran</h4>
<div class="card-biaya">
    <ul class="list-biaya list-unstyled mb-0">
        <li>
            <span>Biaya Sesi Konsultasi (90%)</span>
            <span>Rp <?php echo number_format($harga_profesional,0,',','.'); ?></span>
        </li>
        <li>
            <span>Biaya Layanan Aplikasi (10%)</span>
            <span>Rp <?php echo number_format($biaya_layanan,0,',','.'); ?></span>
        </li>
    </ul>

    <div class="total-line mt-3 pt-3 border-top">
        <div>Total Pembayaran</div>
        <div style="color: #36A6DB;">
            Rp <?php echo number_format($total_bayar,0,',','.'); ?>
        </div>
    </div>
</div>


    <form method="POST" id="paymentForm">
      <input type="hidden" name="konfirmasi" value="1">
      <div class="card-biaya mt-4">
        <label class="fw-bold fs-5 mb-3">Pilih Metode Pembayaran</label>
        <div class="methods">
          <?php $i=0; foreach ($payment_methods as $key=>$pm): $i++; ?>
            <label class="method">
              <input type="radio" class="form-check-input" name="metode" value="<?php echo $pm['label']; ?>" <?php echo ($i===1?'checked':''); ?>>
              <img src="<?php echo $pm['logo']; ?>" alt="">
              <div class="flex-grow-1">
                <div class="fw-semibold"><?php echo $pm['label']; ?></div>
                <div style="font-size:0.9rem;color:#666;"><?php echo $pm['account']; ?></div>
               </div>
                <button type="button" class="copy-btn" onclick="copyText('<?php echo $pm['account']; ?>')">Salin</button>
              </label>
            <?php endforeach; ?>
        </div>
        <div id="instruksi" class="mt-3 text-muted" style="font-size:0.95rem;"></div>
      </div>

        <button type="button" class="btn btn-primary w-100 mt-3" onclick="showPaymentConfirmation()">
        Konfirmasi Pembayaran
        </button>
      <a href="javascript:history.back();" class="btn btn-outline-secondary w-100 mt-2">Kembali</a>
    </form>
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

<footer class="counselink-footer">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 col-md-6 mb-4">
                <div class="footer-brand">
                    <img src="images/LOGO_CL_NOBG.png" alt="Counselink Logo" class="footer-logo">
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
            <p>&copy; <?php echo date('Y'); ?> Counselink. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Modal Konfirmasi Pembayaran -->
<div class="modal fade modal-ui" id="confirmPaymentModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4 position-relative">

      <!-- Logo Counselink (melayang di atas modal) -->
      <div class="modal-header-logo-container">
        <div class="modal-header-logo-wrapper">
          <img src="images/LOGO_CL_NOBG3.png" alt="Logo" class="modal-header-logo">
        </div>
      </div>

      <!-- Judul -->
      <div class="modal-header border-0 mt-4 pt-4">
        <h5 class="modal-title w-100 fw-semibold" id="confirmPaymentTitle">Memvalidasi Pembayaran...</h5>
      </div>

      <div class="modal-body mt-2">
        <!-- Loader -->
        <div class="modal-loader d-flex justify-content-center align-items-center" style="height: 50px;">
          <div class="counselink-loader">
            <div class="dot-1"></div>
            <div class="dot-2"></div>
            <div class="dot-3"></div>
          </div>
        </div>

        <!-- Konten sukses -->
        <div class="form-content-wrapper" style="display:none;">
          <h5 class="fw-semibold mb-2 text-success">✅ Pembayaran Berhasil!</h5>
          <p class="text-muted mb-3">Terima kasih, pembayaran Anda telah dikonfirmasi. Mengalihkan ke chat...</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- CSS Loader & Style -->
<style>
.modal-content {
  border-radius: 20px;
  box-shadow: 0 0 25px rgba(0,0,0,0.2);
  max-width: 360px;
  margin: auto;
  position: relative;
  overflow: visible;
}

/* Loader titik-titik */
.counselink-loader {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 6px;
}
.counselink-loader div {
  width: 8px;
  height: 8px;
  background-color: #007bff;
  border-radius: 50%;
  animation: bounce 1.3s infinite ease-in-out;
}
.counselink-loader .dot-2 { animation-delay: 0.2s; }
.counselink-loader .dot-3 { animation-delay: 0.4s; }

@keyframes bounce {
  0%, 80%, 100% { transform: scale(0); opacity: 0.5; }
  40% { transform: scale(1); opacity: 1; }
}

/* Posisi logo agar overlap sempurna */
.modal-header-logo-container {
  z-index: 5;
}
.modal-header-logo {
  border: 2px solid #fff;
}

.modal-header-logo-container {
    position: absolute;
    top: -35px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 100;
}

/* Wrapper lingkaran logo */
.modal-header-logo-wrapper {
    width: 75px;
    height: 75px;
    background: #fff;
    border-radius: 50%;
    padding: 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    box-shadow: 0 3px 8px rgba(0,0,0,0.15);
}

/* Logo */
.modal-header-logo {
    width: 100%;
    height: auto;
    object-fit: contain;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function copyText(text) {
    // Gunakan Clipboard API
    navigator.clipboard.writeText(text)
        .then(() => {
            // Notifikasi kecil (opsional)
            alert("Nomor berhasil disalin!");
        })
        .catch(err => {
            console.error("Clipboard error:", err);
            
            // Fallback untuk browser yang tidak support Clipboard API
            const temp = document.createElement("textarea");
            temp.value = text;
            document.body.appendChild(temp);
            temp.select();
            document.execCommand("copy");
            document.body.removeChild(temp);

            alert("Nomor berhasil disalin!");
        });
}
</script>


<script>
function showPaymentConfirmation() {
  const modal = new bootstrap.Modal(document.getElementById('confirmPaymentModal'));
  const loader = document.querySelector('#confirmPaymentModal .modal-loader');
  const content = document.querySelector('#confirmPaymentModal .form-content-wrapper');
  const title = document.getElementById('confirmPaymentTitle');

  // Reset modal
  modal.show();
  loader.style.display = 'flex';
  content.style.display = 'none';
  title.textContent = "Memvalidasi Pembayaran...";

  // Simulasi proses validasi
  setTimeout(() => {
    loader.style.opacity = '0';
    setTimeout(() => { loader.style.display = 'none'; }, 300);

    content.style.display = 'block';
    content.style.opacity = '0';
    title.textContent = "Pembayaran Berhasil";

    setTimeout(() => {
      content.style.transition = 'opacity 0.4s ease';
      content.style.opacity = '1';
    }, 100);

    // ============================================
    // 🔥 OTOMATIS SUBMIT FORM SETELAH POPUP SUKSES
    // ============================================
    setTimeout(() => {
      document.getElementById("paymentForm").submit();
    }, 1200);

  }, 2000);
}
</script>


</body>
</html>