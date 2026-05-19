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

// Logic Hapus User
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    // Hapus data pengguna, tapi JANGAN hapus admin!
    $stmt_del = $conn->prepare("DELETE FROM users WHERE id_user = ? AND role = 'user'");
    $stmt_del->bind_param("i", $id);
    $stmt_del->execute();
    $stmt_del->close();
    header("Location: admin_users.php");
    exit;
}

$nama_admin = $_SESSION['nama_panjang'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kelola Pengguna - Admin Counselink</title>
  
  <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@400;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

  <style>
    /* CSS Sidebar SAMA PERSIS dengan home_admin.php */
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
    
    .role-badge { padding: 4px 10px; border-radius: 50px; font-size: 0.8rem; font-weight: 700; }
    .badge-user { background-color: #e0f7fa; color: #008AAD; }
    .badge-admin { background-color: #fff3cd; color: #ffc107; }
    .badge-konselor { background-color: #d1e7dd; color: #0f5132; }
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
            <li><a href="home_admin.php"><i class="bi bi-grid-fill"></i> Dashboard</a></li>
            
            <div class="menu-header">Master Data</div>
            <li><a href="admin_users.php" class="active"><i class="bi bi-people-fill"></i> Data Pengguna</a></li>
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
        <h2 class="fw-bold mb-4">👥 Manajemen Data Pengguna</h2>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 py-3 rounded-top-4">
                <h5 class="fw-bold mb-0">Daftar Seluruh Pengguna Counselink</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Nama Lengkap</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>No. HP</th>
                                <th>Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Ambil semua pengguna kecuali Admin yang sedang login untuk keamanan
                            $q_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
                            if ($q_users->num_rows > 0):
                                while($u = $q_users->fetch_assoc()):
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?php echo htmlspecialchars($u['nama_panjang']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>
                                    <?php 
                                        $role_class = '';
                                        if ($u['role'] == 'admin') $role_class = 'badge-admin';
                                        else if ($u['role'] == 'konselor') $role_class = 'badge-konselor';
                                        else $role_class = 'badge-user';
                                    ?>
                                    <span class="role-badge <?php echo $role_class; ?> text-uppercase"><?php echo htmlspecialchars($u['role']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($u['no_hp']); ?></td>
                                <td><?php echo date("d M Y", strtotime($u['created_at'])); ?></td>
                                <td>
                                    <?php if ($u['role'] == 'user'): ?>
                                        <a href="admin_users.php?delete=<?php echo $u['id_user']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus user ini? Aksi ini tidak dapat dibatalkan.')">
                                            <i class="bi bi-trash"></i> Hapus
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">Kelola di Master</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada pengguna terdaftar (Selain Admin).</td></tr>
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