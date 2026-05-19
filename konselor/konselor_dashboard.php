<?php
session_start();
include '../koneksi.php'; // Path disesuaikan karena file ini ada di root (bukan di folder admin)

// 1. CEK LOGIN & ROLE
if (!isset($_SESSION['login'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SESSION['role'] !== 'konselor') {
    header("Location: ../index.php");
    exit();
}

$nama_konselor = $_SESSION['nama_panjang'];

// 2. CARI DATA PROFESIONAL
$id_profesi = 0;
$tipe_profesi = '';
$foto_profil = '../images/LOGO_CL_NOBG.png'; 

// Cari berdasarkan id_user dari session (lebih reliable dari nama)
$id_konselor_session = $_SESSION['id_user'];
$tables = ['dokter' => 'id_dokter', 'psikolog' => 'id_psikolog', 'trainer' => 'id_trainer', 'pengacara' => 'id_pengacara'];

foreach ($tables as $table => $id_col) {
    if ($id_profesi == 0) {
        $stmt = $conn->prepare("SELECT $id_col, foto FROM $table WHERE $id_col = ?");
        $stmt->bind_param("i", $id_konselor_session);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $id_profesi = $row[$id_col];
            $tipe_profesi = $table;
            if (!empty($row['foto'])) $foto_profil = "../images/$table/" . $row['foto'];
        }
        $stmt->close();
    }
}

// 3. AMBIL DAFTAR CHAT
$daftar_chat = null;
$total_pasien = 0;

if ($id_profesi > 0) {
    $sql_chat = "SELECT s.*, u.nama_panjang as nama_pasien
                 FROM sesi_konsultasi s
                 JOIN users u ON s.id_user = u.id_user
                 WHERE s.id_konselor = ? AND s.tipe_konselor = ?
                 ORDER BY s.created_at DESC";
    
    $stmt = $conn->prepare($sql_chat);
    $stmt->bind_param("is", $id_profesi, $tipe_profesi);
    $stmt->execute();
    $daftar_chat = $stmt->get_result();
    $total_pasien = $daftar_chat->num_rows;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Konselor - Counselink</title>
  
  <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@400;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

  <style>
    body { font-family: 'Josefin Sans', sans-serif; background-color: #f4f6f9; overflow-x: hidden; }
    
    /* Sidebar Style (Sama persis dengan Admin) */
    .sidebar { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #184a62, #008AAD); color: #fff; min-height: 100vh; position: fixed; left: 0; top: 0; z-index: 1000; }
    .sidebar .logo-section { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .sidebar .logo-section img { height: 40px; }
    .sidebar-menu { padding: 20px 0; }
    .sidebar-menu ul { list-style: none; padding: 0; }
    .sidebar-menu a { color: rgba(255,255,255,0.8); text-decoration: none; display: flex; align-items: center; padding: 12px 25px; transition: 0.3s; font-weight: 600; }
    .sidebar-menu a:hover, .sidebar-menu a.active { background-color: rgba(255,255,255,0.2); color: #fff; }
    .sidebar-menu i { margin-right: 12px; font-size: 1.2rem; }
    .menu-header { font-size: 0.75rem; text-transform: uppercase; color: rgba(255,255,255,0.5); padding: 10px 25px 5px; font-weight: 700; margin-top: 10px; }
    
    .main-content { margin-left: 260px; padding: 30px; }

    /* Cards & Banner */
    .welcome-banner { background: linear-gradient(90deg, #36A6DB, #7DC534); color: white; padding: 30px; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 5px 15px rgba(54, 166, 219, 0.3); }
    
    .stats-card { background: #fff; border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; overflow: hidden; margin-bottom: 30px; }
    .stats-card .card-body { padding: 25px; display: flex; justify-content: space-between; align-items: center; }
    .stats-card h3 { font-weight: 700; font-size: 2.5rem; margin: 0; color: #333; }
    .stats-icon { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; opacity: 0.2; background-color: #008AAD; color: #008AAD; }

    /* List Chat Style */
    .chat-item { transition: 0.2s; border-bottom: 1px solid #f0f0f0; padding: 20px; }
    .chat-item:hover { background-color: #f8f9fa; }
    .chat-item:last-child { border-bottom: none; }
    .avatar-circle { width: 50px; height: 50px; background-color: #e9ecef; color: #008AAD; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-right: 15px; }
  </style>
</head>
<body>

<nav class="sidebar">
    <div class="logo-section">
        <img src="../images/LOGO_CL_NOBG.png" alt="Logo">
        <h5 class="mt-2">COUNSELINK<br><small style="font-size: 0.6em; opacity: 0.7;">Panel Konselor</small></h5>
    </div>
    
    <div class="sidebar-menu">
        <ul>
            <div class="menu-header">Utama</div>
            <li><a href="#" class="active"><i class="bi bi-chat-dots-fill"></i> Konsultasi Aktif</a></li>
            <li><a href="#"><i class="bi bi-calendar-event"></i> Jadwal Saya</a></li>
            <li><a href="#"><i class="bi bi-journal-text"></i> Catatan Pasien</a></li>

            <div class="menu-header">Akun</div>
            <li><a href="../account/logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>
</nav>

<div class="main-content">
    <div class="container-fluid">
        
        <div class="welcome-banner d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold">Halo, <?php echo htmlspecialchars($nama_konselor); ?>! 👋</h2>
                <p class="mb-0">Selamat bertugas. Berikut adalah daftar pasien yang menunggu respon Anda.</p>
            </div>
            <div class="bg-white text-success px-3 py-2 rounded-pill fw-bold shadow-sm d-flex align-items-center">
                <i class="bi bi-circle-fill me-2" style="font-size: 10px;"></i> Online
            </div>
        </div>

        <?php if ($id_profesi == 0): ?>
            <div class="alert alert-warning shadow-sm border-0 mb-4">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
                    <div>
                        <h5 class="alert-heading fw-bold mb-1">Profil Profesional Tidak Ditemukan</h5>
                        <p class="mb-0">Nama akun Anda <strong>"<?php echo $nama_konselor; ?>"</strong> tidak ditemukan di database. Harap hubungi Admin.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>

            <div class="row">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="card-body">
                            <div>
                                <h3><?php echo $total_pasien; ?></h3>
                                <p class="text-muted mb-0 fw-bold">Total Pasien</p>
                            </div>
                            <div class="stats-icon bg-primary text-primary bg-opacity-10">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center rounded-top-4">
                    <h5 class="fw-bold mb-0" style="color: #333;">💬 Daftar Chat Masuk</h5>
                </div>
                <div class="card-body p-0">
                    <?php if ($daftar_chat && $daftar_chat->num_rows > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php while ($row = $daftar_chat->fetch_assoc()): ?>
                                <div class="chat-item d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle">
                                            <i class="bi bi-person-fill"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1 fw-bold text-dark" style="font-size: 1.1rem;"><?php echo htmlspecialchars($row['nama_pasien']); ?></h6>
                                            <small class="text-muted">
                                                <i class="bi bi-clock me-1"></i> Sesi dimulai: <?php echo date('d M Y, H:i', strtotime($row['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <a href="konselor_chat.php?id_sesi=<?php echo $row['id_sesi']; ?>" class="btn btn-primary rounded-pill px-4 fw-bold" style="background: linear-gradient(90deg, #008AAD, #36A6DB); border: none;">
                                        Balas Pesan <i class="bi bi-arrow-right ms-2"></i>
                                    </a>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <div class="mb-3 text-muted" style="font-size: 4rem; opacity: 0.2;"><i class="bi bi-chat-square-text"></i></div>
                            <h5 class="text-muted fw-bold">Belum ada pasien</h5>
                            <p class="text-muted small">Pasien akan muncul di sini setelah melakukan pembayaran.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php endif; ?>
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>