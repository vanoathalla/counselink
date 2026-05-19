<?php
session_start();
include '../../koneksi.php'; // pastikan koneksi membuat $conn (mysqli)

// cek login
if (!isset($_SESSION['login'])) {
    header("Location: ../../index.php");
    exit();
}

// pastikan id_dokter dikirim
if (empty($_GET['id_dokter'])) {
    header("Location: kesehatan.php");
    exit();
}

$id_dokter = (int) $_GET['id_dokter'];

// ambil data dokter (prepared statement)
$stmt = $conn->prepare("SELECT * FROM dokter WHERE id_dokter = ?");
$stmt->bind_param("i", $id_dokter);
$stmt->execute();
$res = $stmt->get_result();
$dokter = $res->fetch_assoc();
$stmt->close();

if (!$dokter) {
    // dokter tidak ditemukan
    header("Location: kesehatan.php");
    exit();
}

// ambil data jadwal (urutkan Senin..Minggu)
$sqlJ = "SELECT id_jadwal, hari, jam_mulai, jam_selesai 
         FROM jadwal_dokter 
         WHERE id_dokter = ? 
         ORDER BY FIELD(hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')";
$stmt2 = $conn->prepare($sqlJ);
$stmt2->bind_param("i", $id_dokter);
$stmt2->execute();
$query_jadwal = $stmt2->get_result();
$stmt2->close();

// helper: format waktu (mendukung '08.00', '08:00', '08:00:00', 'Libur')
function format_time_display($t) {
    if ($t === null) return '-';
    $t = trim($t);
    if ($t === '' || strtolower($t) === 'libur') return '-';
    // jika menggunakan titik (08.00) ubah ke 08:00
    if (strpos($t, '.') !== false) {
        $t = str_replace('.', ':', $t);
    }
    // jika hanya HH:MM (5 chars) tambahkan :00 agar strtotime konsisten
    if (preg_match('/^\d{1,2}:\d{2}$/', $t)) {
        $t .= ':00';
    }
    $ts = strtotime($t);
    if ($ts === false) return $t; // fallback tampil apa adanya
    return date('H:i', $ts);
}

// ambil nama user untuk topbar
$nama_user = $_SESSION['nama_panjang'] ?? $_SESSION['username'] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Jadwal Dokter - <?php echo htmlspecialchars($dokter['nama']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Nunito', sans-serif; background-color: #f8f9fa; color: #333; }
        .topbar { background-color: #d91e36; color: white; padding: 12px 20px; }
        .topbar .brand { font-weight: 700; }
        .topbar .user-area { display:flex; gap:12px; align-items:center; }
        .logout-btn { background: transparent; border:1px solid rgba(255,255,255,0.25); color:#fff; padding:6px 10px; border-radius:6px; }
        .container-card { max-width: 1100px; margin: 28px auto; background:#fff; padding:22px; border-radius:10px; box-shadow:0 6px 20px rgba(0,0,0,0.05); }
        .dokter-info { display:flex; gap:20px; align-items:center; margin-bottom:18px; }
        .dokter-info img { width:110px; height:110px; object-fit:cover; border-radius:10px; }
        .dokter-detail h2 { margin:0; color:#d91e36; font-weight:700; }
        .dokter-detail p { margin:4px 0; color:#555; }
        table { width:100%; border-collapse:collapse; margin-top:14px; }
        th, td { padding:12px; border:1px solid #eee; text-align:center; vertical-align:middle; }
        th { background:#f2f2f2; color:#333; }
        .badge-tersedia { background:#2ecc71; color:#fff; padding:6px 10px; border-radius:8px; }
        .badge-libur { background:#e74c3c; color:#fff; padding:6px 10px; border-radius:8px; }
        .back-btn { display:inline-block; margin-top:18px; background:#d91e36; color:#fff; padding:8px 14px; border-radius:8px; text-decoration:none; }
        @media (max-width:768px) {
            .dokter-info { flex-direction:column; align-items:flex-start; }
            .dokter-info img { width:100%; height:200px; border-radius:8px; }
        }
    </style>
</head>
<body>

    <div class="topbar d-flex justify-content-between align-items-center">
        <div class="brand">KonsultasiKu — Jadwal Dokter</div>
        <div class="user-area">
            <div>👋 Hai, <strong><?php echo htmlspecialchars($nama_user); ?></strong></div>
            <a href="../../account/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="container-card">
        <div class="dokter-info">
            <?php
            $foto = 'uploads/' . ($dokter['foto'] ?: 'default-doctor.jpg');
            if (!file_exists($foto)) $foto = 'uploads/default-doctor.jpg';
            ?>
            <img src="<?php echo htmlspecialchars($foto); ?>" alt="<?php echo htmlspecialchars($dokter['nama']); ?>">
            <div class="dokter-detail">
                <h2><?php echo htmlspecialchars($dokter['nama']); ?></h2>
                <p><strong>Spesialisasi:</strong> <?php echo htmlspecialchars($dokter['spesialisasi']); ?></p>
                <?php if (!empty($dokter['pengalaman'])): ?>
                    <p><strong>Pengalaman:</strong> <?php echo htmlspecialchars($dokter['pengalaman']); ?></p>
                <?php endif; ?>
                <?php if (!empty($dokter['kontak'])): ?>
                    <p><strong>Kontak:</strong> <?php echo htmlspecialchars($dokter['kontak']); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <h4 class="mb-2">Jadwal Praktek</h4>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Hari</th>
                        <th>Jam Mulai</th>
                        <th>Jam Selesai</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($query_jadwal && $query_jadwal->num_rows > 0): ?>
                    <?php while ($row = $query_jadwal->fetch_assoc()): 
                        $jamMulai = $row['jam_mulai'];
                        $jamSelesai = $row['jam_selesai'];

                        // treat 'Libur' (jika ada) as libur
                        $isLibur = false;
                        if (is_null($jamMulai) || strtolower(trim($jamMulai)) === 'libur' || trim($jamMulai) === '') {
                            $isLibur = true;
                        }

                        $dispMulai = $isLibur ? '-' : format_time_display($jamMulai);
                        $dispSelesai = $isLibur ? '-' : format_time_display($jamSelesai);
                        $statusBadge = $isLibur ? '<span class="badge-libur">Libur</span>' : '<span class="badge-tersedia">Tersedia</span>';
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['hari']); ?></td>
                            <td><?php echo $dispMulai; ?></td>
                            <td><?php echo $dispSelesai; ?></td>
                            <td><?php echo $statusBadge; ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">Belum ada jadwal untuk dokter ini.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <a href="kesehatan.php" class="back-btn">← Kembali ke Daftar Dokter</a>
    </div>

</body>
</html>