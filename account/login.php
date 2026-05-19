<?php
session_start();
include '../koneksi.php'; // Pastikan path ke koneksi.php sudah benar

$login_error = ""; 

if (isset($_POST['login'])) {
    $identifier = $_POST['username']; // Input bisa berupa Username atau Email
    $password = $_POST['password'];

    // -----------------------------------------------------------
    // 1. CEK KE TABEL USERS (Untuk Admin & User Biasa)
    // -----------------------------------------------------------
    // Menggunakan Prepared Statement untuk keamanan
    $stmt = $conn->prepare("SELECT id_user, nama_panjang, role, password FROM users WHERE username=? OR email=?");
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    $logged_in = false;
    
    if ($user) {
        // Verifikasi Password User/Admin
        if (password_verify($password, $user['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama_panjang'] = $user['nama_panjang'];
            $_SESSION['role'] = $user['role']; 
            $logged_in = true;
            
            // Redirect User/Admin
            if ($user['role'] == 'admin') {
                header("Location: ../admin/home_admin.php");
            } elseif ($user['role'] == 'konselor') {
                header("Location: ../konselor/konselor_dashboard.php");
            } else {
                header("Location: ../home.php"); // User Biasa
            }
            exit;
        } else {
            $login_error = "Password salah!";
        }
    } 

    // -----------------------------------------------------------
    // 2. JIKA TIDAK KETEMU DI USERS DAN BELUM LOGIN, CEK KE TABEL MITRA (KONSELOR)
    // -----------------------------------------------------------
    if (!$logged_in) {
        // Daftar tabel mitra dan kolom ID-nya
        $tables = [
            'dokter'    => 'id_dokter',
            'psikolog'  => 'id_psikolog',
            'pengacara' => 'id_pengacara',
            'trainer'   => 'id_trainer'
        ];

        foreach ($tables as $table => $id_col) {
            // Cek login menggunakan Email (atau Username jika ada di tabel mitra)
            $stmt_mitra = $conn->prepare("SELECT $id_col, nama, email, password FROM $table WHERE email = ?");
            $stmt_mitra->bind_param("s", $identifier);
            $stmt_mitra->execute();
            $res_mitra = $stmt_mitra->get_result();
            $data_mitra = $res_mitra->fetch_assoc();
            $stmt_mitra->close();

            if ($data_mitra) {
                // Cek Password
                if (password_verify($password, $data_mitra['password'])) {
                    $_SESSION['login'] = true;
                    // Simpan ID spesifik dan detail konselor
                    $_SESSION['id_user'] = $data_mitra[$id_col]; 
                    $_SESSION['nama_panjang'] = $data_mitra['nama'];
                    $_SESSION['email'] = $data_mitra['email'];
                    $_SESSION['role'] = 'konselor'; // Set role umum
                    $_SESSION['jenis_konselor'] = $table; // Simpan jenis (dokter/psikolog/dll)
                    
                    header("Location: konselor_dashboard.php");
                    exit;
                } else {
                    $login_error = "Password salah (Akun Mitra " . ucfirst($table) . ")!";
                    $logged_in = true; // User ketemu tapi pass salah, hentikan pengecekan
                    break; 
                }
            }
        }
        
        if (!$logged_in && empty($login_error)) {
             $login_error = "Username atau Email tidak terdaftar!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Counselink</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow-sm">
        <div class="card-body">
          <h3 class="text-center text-primary mb-4">Login</h3>
          <?php if (!empty($login_error)): ?>
            <div class="alert alert-danger"><?php echo $login_error; ?></div>
          <?php endif; ?>
          <form method="post">
            <div class="mb-3">
              <label class="form-label">Username atau Email</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
          </form>
          <p class="text-center mt-3">Belum punya akun? <a href="register.php">Daftar disini</a></p>
          <p class="text-center"><a href="../index.php">← Kembali ke Beranda</a></p>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>