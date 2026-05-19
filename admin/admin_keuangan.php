<?php
session_start();
// Mundur satu folder untuk koneksi
include '../koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// Logic Disburse
if (isset($_GET['salurkan_id'])) {
    $id = (int) $_GET['salurkan_id'];
    $stmt_upd = $conn->prepare("UPDATE transaksi SET status_penyaluran='selesai' WHERE id_transaksi = ?");
    $stmt_upd->bind_param("i", $id);
    $stmt_upd->execute();
    $stmt_upd->close();
    // Redirect tetap ke file ini sendiri
    header("Location: admin_keuangan.php");
    exit;
}

$total_masuk = $conn->query("SELECT SUM(jumlah_bayar) as total FROM transaksi WHERE status_pembayaran='lunas'")->fetch_assoc()['total'];
$total_profit = $conn->query("SELECT SUM(potongan_admin) as total FROM transaksi WHERE status_pembayaran='lunas'")->fetch_assoc()['total'];
$total_hutang = $conn->query("SELECT SUM(jumlah_bersih) as total FROM transaksi WHERE status_pembayaran='lunas' AND status_penyaluran='belum'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Keuangan - Admin Counselink</title>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        /* CSS Sidebar SAMA PERSIS dengan menu Master Data */
        body { font-family: 'Josefin Sans', sans-serif; background-color: #f4f6f9; overflow-x: hidden; }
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
        
        .fin-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border-left: 5px solid #ccc; }
        .fin-card h3 { font-weight: 700; margin: 0; color: #333; }
        .border-blue { border-left-color: #36A6DB; }
        .border-green { border-left-color: #7DC534; }
        .border-orange { border-left-color: #fd7e14; }
        .table-container { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .status-badge { padding: 5px 12px; border-radius: 50px; font-size: 0.8rem; font-weight: 700; }
        .bg-soft-green { background-color: #d1e7dd; color: #0f5132; }
        .bg-soft-red { background-color: #f8d7da; color: #842029; }
        .bg-soft-yellow { background-color: #fff3cd; color: #664d03; }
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
            <li><a href="admin_users.php"><i class="bi bi-people-fill"></i> Data Pengguna</a></li>
            <li><a href="admin_dokter.php"><i class="bi bi-heart-pulse-fill"></i> Kelola Dokter</a></li>
            <li><a href="admin_psikolog.php"><i class="bi bi-emoji-smile-fill"></i> Kelola Psikolog</a></li>
            <li><a href="admin_pengacara.php"><i class="bi bi-bank2"></i> Kelola Pengacara</a></li>
            <li><a href="admin_trainer.php"><i class="bi bi-bicycle"></i> Kelola Trainer</a></li>

            <div class="menu-header">Keuangan</div>
            <li><a href="admin_keuangan.php" class="active"><i class="bi bi-wallet2"></i> Keuangan & Transaksi</a></li>

            <div class="menu-header">Akun</div>
            <li><a href="../account/logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </div>
</nav>
<div class="main-content">
    <h3 class="fw-bold mb-4">💰 Manajemen Keuangan</h3>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="fin-card border-blue">
                <h6>Total Pemasukan (Gross)</h6>
                <h3>Rp <?php echo number_format($total_masuk, 0, ',', '.'); ?></h3>
            </div>
            
        </div>
        <div class="col-md-4">
            <div class="fin-card border-green">
                <h6>Keuntungan Platform (Nett)</h6>
                <h3>Rp <?php echo number_format($total_profit, 0, ',', '.'); ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="fin-card border-orange">
                <h6>Wajib Disalurkan (Pending)</h6>
                <h3 class="text-warning">Rp <?php echo number_format($total_hutang, 0, ',', '.'); ?></h3>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" id="financeTab" role="tablist">
        <li class="nav-item"><button class="nav-link active" id="masuk-tab" data-bs-toggle="tab" data-bs-target="#masuk" type="button">📥 Riwayat Transaksi</button></li>
        <li class="nav-item"><button class="nav-link" id="keluar-tab" data-bs-toggle="tab" data-bs-target="#keluar" type="button">📤 Penyaluran Dana</button></li>
    </ul>

    <div class="tab-content table-container" id="financeTabContent">
        <div class="tab-pane fade show active" id="masuk" role="tabpanel">
            <h5 class="mb-3">Daftar Pembayaran User</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>ID</th><th>User</th><th>Layanan</th><th>Total</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php $q_masuk = $conn->query("SELECT * FROM transaksi ORDER BY tanggal DESC"); while($row = $q_masuk->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $row['id_transaksi']; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_user']); ?></td>
                            <td><?php echo htmlspecialchars($row['jenis_layanan']); ?></td>
                            <td>Rp <?php echo number_format($row['jumlah_bayar'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if($row['status_pembayaran'] == 'lunas'): ?><span class="status-badge bg-soft-green">LUNAS</span><?php else: ?><span class="status-badge bg-soft-yellow">PENDING</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="tab-pane fade" id="keluar" role="tabpanel">
            <h5 class="mb-3">Tagihan ke Konselor</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>Konselor</th><th>Tagihan (Nett)</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php $q_salur = $conn->query("SELECT * FROM transaksi WHERE status_pembayaran='lunas' ORDER BY status_penyaluran ASC"); while($row = $q_salur->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-bold"><?php echo htmlspecialchars($row['nama_konselor']); ?></td>
                            <td class="text-success">Rp <?php echo number_format($row['jumlah_bersih'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if($row['status_penyaluran'] == 'selesai'): ?><span class="status-badge bg-soft-green">SUDAH</span><?php else: ?><span class="status-badge bg-soft-red">BELUM</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['status_penyaluran'] == 'belum'): ?>
                                    <a href="admin_keuangan.php?salurkan_id=<?php echo $row['id_transaksi']; ?>" class="btn btn-sm btn-primary" onclick="return confirm('Sudah transfer?')">Salurkan</a>
                                <?php else: ?><button class="btn btn-sm btn-secondary" disabled>Selesai</button><?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>