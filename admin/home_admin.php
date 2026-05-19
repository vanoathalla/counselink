<?php
session_start();
// Mundur satu folder (../) untuk mengambil koneksi.php
include '../koneksi.php';

// Cek Login & Role
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    // Jika salah, kembalikan ke index di folder luar
    header("Location: ../index.php");
    exit;
}

$nama_admin = $_SESSION['nama_panjang'];

// Query Statistik
$q_user = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='user'");
$t_user = $q_user->fetch_assoc()['total'];

$t_dokter = $conn->query("SELECT COUNT(*) as total FROM dokter")->fetch_assoc()['total'];
$t_psikolog = $conn->query("SELECT COUNT(*) as total FROM psikolog")->fetch_assoc()['total'];
$t_pengacara = $conn->query("SELECT COUNT(*) as total FROM pengacara")->fetch_assoc()['total'];
$t_trainer = $conn->query("SELECT COUNT(*) as total FROM trainer")->fetch_assoc()['total'];
$total_mitra = $t_dokter + $t_psikolog + $t_pengacara + $t_trainer;
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard - Counselink</title>
  
  <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@400;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

  <style>
    body { font-family: 'Josefin Sans', sans-serif; background-color: #f4f6f9; overflow-x: hidden; }
    /* Sidebar Style */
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
    .stats-card { background: #fff; border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; overflow: hidden; }
    .stats-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
    .stats-card .card-body { padding: 25px; display: flex; justify-content: space-between; align-items: center; }
    .stats-card h3 { font-weight: 700; font-size: 2.5rem; margin: 0; color: #333; }
    .stats-icon { width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; opacity: 0.2; }
    .card-blue .stats-icon { background-color: #008AAD; color: #008AAD; }
    .card-green .stats-icon { background-color: #7DC534; color: #7DC534; }
    .card-orange .stats-icon { background-color: #fd7e14; color: #fd7e14; }
    .card-red .stats-icon { background-color: #dc3545; color: #dc3545; }
    .welcome-banner { background: linear-gradient(90deg, #36A6DB, #7DC534); color: white; padding: 30px; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 5px 15px rgba(54, 166, 219, 0.3); }
  </style>
</head>
<body>

<nav class="sidebar">
    <div class="logo-section">
        <img src="../images/LOGO_CL_NOBG.png" alt="Logo">
        <h5 class="mt-2">COUNSELINK<br><small style="font-size: 0.6em; opacity: 0.7;">Admin Panel</small></h5>
    </div>
    
    <div class="sidebar-menu">
        <ul>
            <div class="menu-header">Utama</div>
            <li><a href="home_admin.php" class="active"><i class="bi bi-grid-fill"></i> Dashboard</a></li>
            
            <div class="menu-header">Master Data</div>
            <li><a href="admin_users.php"><i class="bi bi-people-fill"></i> Data Pengguna</a></li>
            <li><a href="admin_dokter.php"><i class="bi bi-heart-pulse-fill"></i> Kelola Dokter</a></li>
            <li><a href="admin_psikolog.php"><i class="bi bi-emoji-smile-fill"></i> Kelola Psikolog</a></li>
            <li><a href="admin_pengacara.php"><i class="bi bi-bank2"></i> Kelola Pengacara</a></li>
            <li><a href="admin_trainer.php"><i class="bi bi-bicycle"></i> Kelola Trainer</a></li>

            <div class="menu-header">Keuangan</div>
            <li><a href="admin_keuangan.php"><i class="bi bi-wallet2"></i> Keuangan & Transaksi</a></li>

            <div class="menu-header">Akun</div>
            <li><a href="../account/logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>
</nav>

<div class="main-content">
    <div class="container-fluid">
        <div class="welcome-banner d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold">Halo, Admin <?php echo htmlspecialchars($nama_admin); ?>! 👋</h2>
                <p class="mb-0">Selamat datang kembali di panel kontrol Counselink.</p>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="stats-card card-blue">
                    <div class="card-body">
                        <div><h3><?php echo $t_user; ?></h3><p>Total User</p></div>
                        <div class="stats-icon bg-primary text-primary bg-opacity-10"><i class="bi bi-people-fill"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stats-card card-green">
                    <div class="card-body">
                        <div><h3><?php echo $total_mitra; ?></h3><p>Total Mitra Ahli</p></div>
                        <div class="stats-icon bg-success text-success bg-opacity-10"><i class="bi bi-briefcase-fill"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stats-card card-orange">
                    <div class="card-body">
                        <div><h3><?php echo $t_dokter; ?></h3><p>Dokter Aktif</p></div>
                        <div class="stats-icon bg-warning text-warning bg-opacity-10"><i class="bi bi-heart-pulse"></i></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center rounded-top-4">
                <h5 class="fw-bold mb-0">👥 User Baru Bergabung</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Nama</th><th>Email</th><th>Tanggal Gabung</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q_recent = $conn->query("SELECT * FROM users WHERE role='user' ORDER BY created_at DESC LIMIT 5");
                            if ($q_recent->num_rows > 0):
                                while($u = $q_recent->fetch_assoc()):
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?php echo htmlspecialchars($u['nama_panjang']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><?php echo date("d M Y", strtotime($u['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="3" class="text-center py-4 text-muted">Belum ada user.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>