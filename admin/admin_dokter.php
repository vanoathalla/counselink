<?php
session_start();
include '../koneksi.php';

// Cek Login & Role
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}

// =================================================================
// 1. TENTUKAN DAFTAR SPESIALISASI DOKTER (Dari ENUM di tabel dokter)
// =================================================================
$spesialisasi_list = [];
try {
    // Ambil daftar ENUM spesialisasi dari struktur database
    $result = $conn->query("SHOW COLUMNS FROM dokter LIKE 'spesialisasi'");
    if ($result && $row = $result->fetch_assoc()) {
        preg_match('/enum\((.*)\)/', $row['Type'], $matches);
        // Membersihkan dan membuat array dari daftar ENUM
        $spesialisasi_list = array_map(fn($v) => trim($v, "'"), explode(',', $matches[1]));
    }
} catch (\Throwable $th) {
    // Fallback sesuai dengan struktur yang umum untuk dokter
    $spesialisasi_list = ['Dokter Umum', 'Dokter Kulit', 'Dokter Gigi', 'Dokter Anak', 'Dokter Penyakit Dalam', 'Dokter Saraf', 'Dokter Kandungan', 'Dokter THT'];
}

$upload_dir = '../images/dokter/'; // Folder untuk foto dokter
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);


// =================================================================
// 2. LOGIC: TAMBAH DOKTER (INSERT)
// =================================================================
if (isset($_POST['add_dokter'])) { // Nama tombol aksi disesuaikan
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_BCRYPT) : null;
    $spesialisasi = $_POST['spesialisasi'];
    $pengalaman = $_POST['pengalaman'];
    $str_nomor = $_POST['str_nomor']; // Kolom unik disesuaikan
    $nama_bank = $_POST['nama_bank'];
    $norek = $_POST['norek'];
    $deskripsi = $_POST['deskripsi'];
    $harga = (float)$_POST['harga_konsultasi']; 
    $status_online = 1;

    $foto = $_FILES['foto'];
    $file_name = null;
    if ($foto['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($foto['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('dok_') . ".$ext"; // Prefix file disesuaikan
        move_uploaded_file($foto['tmp_name'], $upload_dir . $file_name);
    }

    // Prepared Statement untuk INSERT (Tabel dan kolom disesuaikan)
    $stmt = $conn->prepare("INSERT INTO dokter (nama, spesialisasi, pengalaman, str_nomor, foto, deskripsi, status_online, email, password, nama_bank, norek, harga_konsultasi)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("ssssssissssd", 
        $nama, $spesialisasi, $pengalaman, $str_nomor, // Kolom STR di sini
        $file_name, $deskripsi, $status_online, 
        $email, $password, $nama_bank, $norek, $harga
    );
    $stmt->execute();
    $stmt->close();

    $_SESSION['message'] = ['type'=>'success','text'=>'Dokter berhasil ditambahkan!'];
    header("Location: admin_dokter.php"); // Redirect disesuaikan
    exit;
}


// =================================================================
// 3. LOGIC: EDIT DOKTER (UPDATE)
// =================================================================
if (isset($_POST['edit_dokter'])) { // Nama tombol aksi disesuaikan
    $id = $_POST['id_dokter']; // Nama ID disesuaikan
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $newpass = $_POST['password'];
    $spesialisasi = $_POST['spesialisasi'];
    $pengalaman = $_POST['pengalaman'];
    $str_nomor = $_POST['str_nomor']; // Kolom unik disesuaikan
    $nama_bank = $_POST['nama_bank'];
    $norek = $_POST['norek'];
    $deskripsi = $_POST['deskripsi'];
    $harga = (float)$_POST['harga_konsultasi'];

    $file_name = null;
    if ($_FILES['foto_baru']['error'] === UPLOAD_ERR_OK) {
        // Ambil nama foto lama
        $stmt_select_foto = $conn->prepare("SELECT foto FROM dokter WHERE id_dokter = ?"); // Tabel dan ID disesuaikan
        $stmt_select_foto->bind_param("i", $id);
        $stmt_select_foto->execute();
        $oldfile = $stmt_select_foto->get_result()->fetch_assoc()['foto'] ?? null;
        $stmt_select_foto->close();

        // Hapus file lama
        if ($oldfile && file_exists($upload_dir . $oldfile)) {
            unlink($upload_dir . $oldfile);
        }

        // Upload file baru
        $ext = pathinfo($_FILES['foto_baru']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('dok_') . ".$ext"; // Prefix file disesuaikan
        move_uploaded_file($_FILES['foto_baru']['tmp_name'], $upload_dir . $file_name);
    }

    // Bangun Query dan Parameter secara dinamis
    $set_clauses = [
        "nama = ?", "email = ?", "spesialisasi = ?", "pengalaman = ?", 
        "str_nomor = ?", "nama_bank = ?", "norek = ?", "deskripsi = ?", "harga_konsultasi = ?" // Kolom unik disesuaikan
    ];
    $types = "ssssssssd";
    $params = [
        $nama, $email, $spesialisasi, $pengalaman, $str_nomor, // Kolom STR di sini
        $nama_bank, $norek, $deskripsi, $harga
    ];
    
    // Opsi ganti password
    if (!empty($newpass)) {
        $password_hash = password_hash($newpass, PASSWORD_BCRYPT);
        $set_clauses[] = "password = ?";
        $types .= "s";
        $params[] = $password_hash;
    }

    // Opsi ganti foto
    if ($file_name !== null) {
        $set_clauses[] = "foto = ?";
        $types .= "s";
        $params[] = $file_name;
    }

    $query = "UPDATE dokter SET " . implode(', ', $set_clauses) . " WHERE id_dokter = ?"; // Tabel dan ID disesuaikan
    $types .= "i";
    $params[] = $id; 

    // Eksekusi Prepared Statement
    $stmt = $conn->prepare($query);
    
    // Pengikatan Parameter Dinamis
    $bind_names = [$types];
    for ($i = 0; $i < count($params); $i++) {
        $bind_names[] = &$params[$i]; // Pass parameter by reference
    }
    
    // Panggil bind_param
    call_user_func_array([$stmt, 'bind_param'], $bind_names);

    if ($stmt->execute()) {
        $_SESSION['message'] = ['type'=>'success','text'=>'Data dokter diperbarui!']; // Pesan disesuaikan
    } else {
        $_SESSION['message'] = ['type'=>'danger','text'=>'Gagal memperbarui data dokter. Error: ' . $stmt->error]; // Pesan disesuaikan
    }
    $stmt->close();
    
    header("Location: admin_dokter.php"); // Redirect disesuaikan
    exit;
}


// =================================================================
// 4. LOGIC: HAPUS DOKTER (DELETE)
// =================================================================
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    // 1. Ambil nama foto lama
    $stmt_select = $conn->prepare("SELECT foto FROM dokter WHERE id_dokter = ?"); // Tabel dan ID disesuaikan
    $stmt_select->bind_param("i", $id);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();
    $foto = $result_select->fetch_assoc()['foto'] ?? null;
    $stmt_select->close();

    // 2. Hapus file
    if ($foto && file_exists($upload_dir . $foto)) {
        unlink($upload_dir . $foto);
    }
    
    // 3. Hapus record DB
    $stmt_delete = $conn->prepare("DELETE FROM dokter WHERE id_dokter = ?"); // Tabel dan ID disesuaikan
    $stmt_delete->bind_param("i", $id);
    $stmt_delete->execute();
    $stmt_delete->close();

    $_SESSION['message'] = ['type'=>'danger','text'=>'Data dokter dihapus!']; // Pesan disesuaikan
    header("Location: admin_dokter.php"); // Redirect disesuaikan
    exit;
}

// =================================================================
// 5. FETCH DATA, SEARCH, FILTER & SORT LOGIC (REVISI)
// =================================================================
$search_keyword = $_GET['search'] ?? '';
$filter_spesialisasi = $_GET['spesialisasi_filter'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'nama';
$sort_order = $_GET['sort_order'] ?? 'ASC';

// ------------------------------------
// 5a. Building WHERE Clause (Search & Filter)
// ------------------------------------
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search_keyword)) {
    // Search by nama, email, str_nomor, or deskripsi
    $search_pattern = "%" . $search_keyword . "%";
    $where_clauses[] = "(nama LIKE ? OR email LIKE ? OR str_nomor LIKE ? OR deskripsi LIKE ?)";
    $types .= "ssss";
    $params[] = $search_pattern;
    $params[] = $search_pattern;
    $params[] = $search_pattern;
    $params[] = $search_pattern;
}

if (!empty($filter_spesialisasi) && $filter_spesialisasi !== 'all') {
    $where_clauses[] = "spesialisasi = ?";
    $types .= "s";
    $params[] = $filter_spesialisasi;
}

$where_sql = count($where_clauses) > 0 ? " WHERE " . implode(' AND ', $where_clauses) : "";

// ------------------------------------
// 5b. Building ORDER BY Clause (Sort)
// ------------------------------------
$allowed_sort_columns = ['nama', 'spesialisasi', 'pengalaman', 'harga_konsultasi']; 
if (!in_array($sort_by, $allowed_sort_columns)) {
    $sort_by = 'nama'; // Default
}
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC'; // Sanitize
$order_sql = " ORDER BY $sort_by $sort_order";


// ------------------------------------
// 5c. Final Query Execution
// ------------------------------------
$query_sql = "SELECT * FROM dokter" . $where_sql . $order_sql;

// Using prepared statement for SELECT when there are parameters
if (count($params) > 0) {
    $stmt = $conn->prepare($query_sql);
    
    // Dynamic binding for SELECT statement
    $bind_names = [$types];
    for ($i = 0; $i < count($params); $i++) {
        $bind_names[] = &$params[$i]; 
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
    
    $stmt->execute();
    $data = $stmt->get_result();
    $stmt->close();
} else {
    // Simple query if no search/filter parameters
    $data = $conn->query($query_sql);
}

$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Kelola Dokter - Admin Counselink</title>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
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
        .psikolog-photo { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }
        .card-header .btn-primary { background-color: #7DC534; border-color: #7DC534; transition: 0.3s; }
        .card-header .btn-primary:hover { background-color: #61a629; border-color: #61a629; }
        .modal .form-label { font-weight: 600; }
        table td, table th { vertical-align: middle; }
        .small-muted { font-size: 0.85rem; color: #6c757d; }
        /* Style untuk hash-box agar SEBARIS, overflow tersembunyi */
        .hash-box { 
            font-family: monospace; 
            font-size: 0.85rem; 
            word-break: break-all; 
            background-color: #e9ecef; 
            padding: .375rem .75rem; 
            border-radius: .25rem; 
            height: 38px; 
            line-height: 1.5; 
            overflow: hidden; 
            display: block; 
            width: 150px; 
            white-space: nowrap;
            text-overflow: ellipsis; 
        }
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
            <li><a href="admin_dokter.php" class="active"><i class="bi bi-heart-pulse-fill"></i> Kelola Dokter</a></li> <li><a href="admin_psikolog.php"><i class="bi bi-emoji-smile-fill"></i> Kelola Psikolog</a></li>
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
        <h2 class="fw-bold mb-4">⚕️ Manajemen Data Dokter</h2> 
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message['type']; ?> alert-dismissible fade show" role="alert">
                <?php echo $message['text']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body">
                <form method="GET" action="admin_dokter.php" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="search_input" class="form-label small fw-bold">Cari (Nama, Email, STR, Deskripsi)</label>
                        <div class="input-group">
                            <input type="text" name="search" id="search_input" class="form-control" placeholder="Cari dokter..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                            <?php if (!empty($search_keyword) || $filter_spesialisasi !== 'all' || $sort_by != 'nama' || $sort_order != 'ASC'): ?>
                                <a href="admin_dokter.php" class="btn btn-outline-secondary" title="Hapus Filter & Pencarian"><i class="bi bi-x-lg"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label for="filter_spesialisasi" class="form-label small fw-bold">Filter Spesialisasi</label>
                        <select name="spesialisasi_filter" id="filter_spesialisasi" class="form-select">
                            <option value="all">Semua Spesialisasi</option>
                            <?php foreach ($spesialisasi_list as $sp): ?>
                                <option value="<?php echo htmlspecialchars($sp); ?>" <?php echo ($filter_spesialisasi === $sp) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sp); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="sort_by" class="form-label small fw-bold">Urutkan Berdasarkan</label>
                        <div class="input-group">
                            <select name="sort_by" id="sort_by" class="form-select">
                                <option value="nama" <?php echo ($sort_by === 'nama') ? 'selected' : ''; ?>>Nama</option>
                                <option value="spesialisasi" <?php echo ($sort_by === 'spesialisasi') ? 'selected' : ''; ?>>Spesialisasi</option>
                                <option value="pengalaman" <?php echo ($sort_by === 'pengalaman') ? 'selected' : ''; ?>>Pengalaman</option>
                                <option value="harga_konsultasi" <?php echo ($sort_by === 'harga_konsultasi') ? 'selected' : ''; ?>>Harga Konsultasi</option>
                            </select>
                            <select name="sort_order" class="form-select" style="max-width: 90px;">
                                <option value="ASC" <?php echo ($sort_order === 'ASC') ? 'selected' : ''; ?>>ASC</option>
                                <option value="DESC" <?php echo ($sort_order === 'DESC') ? 'selected' : ''; ?>>DESC</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-1 d-grid">
                        <button type="submit" class="btn btn-primary">Terapkan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header d-flex justify-content-between align-items-center bg-white border-0 py-3 rounded-top-4">
                <h5 class="fw-bold mb-0">Daftar Dokter di Counselink</h5> <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDokterModal"> <i class="bi bi-plus-circle-fill"></i> Tambah Dokter </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Foto</th>
                                <th>Nama Dokter</th> <th>Email</th>
                                <th>Password (hash)</th> 
                                <th>Spesialisasi</th>
                                <th>Nomor STR</th> <th>Bank / No. Rek</th> 
                                <th>Harga Konsul</th>
                                <th style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($data->num_rows > 0): ?>
                                <?php while($d = $data->fetch_assoc()): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <img src="<?php echo $upload_dir . htmlspecialchars($d['foto'] ?? 'default.png'); ?>" 
                                                alt="<?php echo htmlspecialchars($d['nama']); ?>" class="psikolog-photo">
                                        </td>
                                        <td class="fw-bold text-nowrap"><?php echo htmlspecialchars($d['nama']); ?></td>
                                        <td class="text-nowrap"><?php echo htmlspecialchars($d['email'] ?? '-'); ?></td>
                                        <td class="px-3">
                                            <div class="hash-box small-muted" title="<?php echo htmlspecialchars($d['password'] ?? '-'); ?>">
                                                <?php echo htmlspecialchars($d['password'] ?? '-'); ?>
                                            </div>
                                        </td>
                                        <td class="text-nowrap"><?php echo htmlspecialchars($d['spesialisasi']); ?></td>
                                        <td class="text-nowrap"><?php echo htmlspecialchars($d['str_nomor']); ?></td> <td>
                                            <div><?php echo htmlspecialchars($d['nama_bank'] ?? '-'); ?></div>
                                            <div class="small-muted"><?php echo htmlspecialchars($d['norek'] ?? '-'); ?></div>
                                        </td>
                                        <td class="text-nowrap">Rp <?php echo number_format($d['harga_konsultasi'], 0, ',', '.'); ?></td>
                                        <td class="text-nowrap">
                                            <span class="d-flex flex-nowrap">
                                                <button class="btn btn-sm btn-info text-white me-1 btn-edit" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editDokterModal" data-id="<?php echo $d['id_dokter']; ?>" data-nama="<?php echo htmlspecialchars($d['nama']); ?>"
                                                    data-email="<?php echo htmlspecialchars($d['email'] ?? ''); ?>"
                                                    data-password="<?php echo htmlspecialchars($d['password'] ?? ''); ?>"
                                                    data-spesialisasi="<?php echo htmlspecialchars($d['spesialisasi']); ?>"
                                                    data-pengalaman="<?php echo htmlspecialchars($d['pengalaman']); ?>"
                                                    data-str="<?php echo htmlspecialchars($d['str_nomor']); ?>" data-deskripsi="<?php echo htmlspecialchars($d['deskripsi']); ?>"
                                                    data-foto="<?php echo htmlspecialchars($d['foto'] ?? ''); ?>"
                                                    data-nama_bank="<?php echo htmlspecialchars($d['nama_bank'] ?? ''); ?>"
                                                    data-norek="<?php echo htmlspecialchars($d['norek'] ?? ''); ?>"
                                                    data-harga="<?php echo htmlspecialchars($d['harga_konsultasi']); ?>">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </button>
                                                
                                                <a href="admin_dokter.php?delete_id=<?php echo $d['id_dokter']; ?>" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Yakin ingin menghapus data dokter <?php echo htmlspecialchars($d['nama']); ?>? Aksi ini tidak dapat dibatalkan.')"> <i class="bi bi-trash"></i> Hapus
                                                </a>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="9" class="text-center py-4 text-muted">Data Dokter tidak ditemukan. <?php if (!empty($search_keyword) || $filter_spesialisasi !== 'all') echo 'Coba reset pencarian/filter.'; ?></td></tr> 
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addDokterModal" tabindex="-1"> <div class="modal-dialog modal-lg">
    <div class="modal-content">
        <form method="post" action="admin_dokter.php" enctype="multipart/form-data"> <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Data Dokter Baru</h5> <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Dokter</label> <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Spesialisasi</label>
                        <select name="spesialisasi" class="form-select" required>
                            <option value="" disabled selected>Pilih Spesialisasi</option>
                            <?php foreach ($spesialisasi_list as $sp): ?>
                                <option value="<?php echo htmlspecialchars($sp); ?>"><?php echo htmlspecialchars($sp); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password (will be hashed)</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Pengalaman (Contoh: 5 Tahun)</label>
                        <input type="text" name="pengalaman" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nomor STR</label> <input type="text" name="str_nomor" class="form-control" required> 
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Bank</label>
                        <input type="text" name="nama_bank" class="form-control" placeholder="Contoh: BCA" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">No. Rekening</label>
                        <input type="text" name="norek" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Harga Konsultasi (Rp)</label>
                        <input type="number" step="1" name="harga_konsultasi" class="form-control" value="0" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Foto Dokter</label> <input type="file" name="foto" class="form-control" accept="image/*" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi Singkat</label>
                    <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add_dokter" class="btn btn-primary">Simpan Data</button> </div>
        </form>
    </div>
</div>
</div>

<div class="modal fade" id="editDokterModal" tabindex="-1"> <div class="modal-dialog modal-lg">
    <div class="modal-content">
        <form method="post" action="admin_dokter.php" enctype="multipart/form-data" id="editDokterForm"> <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Edit Data Dokter</h5> <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_dokter" id="edit_id_dokter"> <input type="hidden" name="foto_lama" id="edit_foto_lama">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Dokter</label> <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Spesialisasi</label>
                        <select name="spesialisasi" id="edit_spesialisasi" class="form-select" required>
                            <option value="" disabled selected>Pilih Spesialisasi</option>
                            <?php foreach ($spesialisasi_list as $sp): ?>
                                <option value="<?php echo htmlspecialchars($sp); ?>"><?php echo htmlspecialchars($sp); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Current Password (hashed)</label>
                        <div class="hash-box" id="edit_current_password" style="cursor: default; width: 100%; height: auto; max-height: 38px;">-</div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Ganti Password (kosongkan jika tidak ingin mengganti)</label>
                        <input type="password" name="password" id="edit_password" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Pengalaman</label>
                        <input type="text" name="pengalaman" id="edit_pengalaman" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nomor STR</label> 
                        <input type="text" name="str_nomor" id="edit_str_nomor" class="form-control" required> </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nama Bank</label>
                        <input type="text" name="nama_bank" id="edit_nama_bank" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">No. Rekening</label>
                        <input type="text" name="norek" id="edit_norek" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Harga Konsultasi (Rp)</label>
                        <input type="number" step="1" name="harga_konsultasi" id="edit_harga_konsultasi" class="form-control" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Ganti Foto Dokter (Kosongkan jika tidak ingin ganti)</label> <input type="file" name="foto_baru" class="form-control" accept="image/*">
                    <small class="form-text text-muted">Foto saat ini: <span id="current_foto_name"></span></small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi Singkat</label>
                    <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="3"></textarea>
                </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="edit_dokter" class="btn btn-info text-white">Simpan Perubahan</button> </div>
        </form>
    </div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var editModal = document.getElementById('editDokterModal'); // ID Modal disesuaikan
    editModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        
        // Ambil data dari data-* attributes
        var id = button.getAttribute('data-id');
        var nama = button.getAttribute('data-nama');
        var email = button.getAttribute('data-email');
        var password = button.getAttribute('data-password') || '';
        var spesialisasi = button.getAttribute('data-spesialisasi');
        var pengalaman = button.getAttribute('data-pengalaman');
        var str = button.getAttribute('data-str'); // Data attribute disesuaikan (STR)
        var deskripsi = button.getAttribute('data-deskripsi');
        var foto = button.getAttribute('data-foto');
        var nama_bank = button.getAttribute('data-nama_bank');
        var norek = button.getAttribute('data-norek');
        var harga = button.getAttribute('data-harga');

        // Isi ke dalam form modal
        document.getElementById('edit_id_dokter').value = id; // ID disesuaikan
        document.getElementById('edit_foto_lama').value = foto || '';
        document.getElementById('edit_nama').value = nama || '';
        document.getElementById('edit_email').value = email || '';
        document.getElementById('edit_current_password').textContent = password || '-';
        document.getElementById('edit_password').value = ''; 
        document.getElementById('edit_pengalaman').value = pengalaman || '';
        document.getElementById('edit_str_nomor').value = str || ''; // ID disesuaikan
        document.getElementById('edit_deskripsi').value = deskripsi || '';
        document.getElementById('current_foto_name').textContent = foto || 'Tidak ada foto';
        document.getElementById('edit_nama_bank').value = nama_bank || '';
        document.getElementById('edit_norek').value = norek || '';
        
        // Atur harga dengan format number biasa (tanpa titik/koma)
        document.getElementById('edit_harga_konsultasi').value = parseFloat(harga) || 0; 
        
        // Set pilihan spesialisasi yang sudah ada
        document.getElementById('edit_spesialisasi').value = spesialisasi || '';
    });
});
</script>
</body>
</html>