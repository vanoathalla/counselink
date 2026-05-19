<?php
include '../koneksi.php';

if (isset($_POST['register'])) {
    $nama_panjang = trim($_POST['nama_panjang']);
    $gender       = $_POST['gender'];
    $ttl          = $_POST['ttl'];
    $umur         = (int) $_POST['umur'];
    $no_hp        = trim($_POST['no_hp']);
    $email        = trim($_POST['email']);
    $nik          = trim($_POST['nik']);
    $alamat       = trim($_POST['alamat']);
    $username     = trim($_POST['username']);
    $password     = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role         = 'user';

    // Cek apakah username atau email sudah digunakan (prepared statement)
    $check = $conn->prepare("SELECT id_user FROM users WHERE username = ? OR email = ?");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $error = "Username atau email sudah terdaftar!";
        $check->close();
    } else {
        $check->close();
        $sql = $conn->prepare("INSERT INTO users (nama_panjang, gender, ttl, umur, no_hp, email, nik, alamat, username, password, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $sql->bind_param("sssississss", $nama_panjang, $gender, $ttl, $umur, $no_hp, $email, $nik, $alamat, $username, $password, $role);

        if ($sql->execute()) {
            $sql->close();
            echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='login.php';</script>";
        } else {
            $error = 'Terjadi kesalahan: ' . $sql->error;
            $sql->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register - Halodoc Mini</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5 mb-5">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow-sm">
        <div class="card-body">
          <h3 class="text-center text-primary mb-4">Register Akun</h3>
          <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
          <?php endif; ?>
          <form method="post">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_panjang" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Jenis Kelamin</label>
                <select name="gender" class="form-select" required>
                  <option value="">Pilih...</option>
                  <option value="Laki-laki">Laki-laki</option>
                  <option value="Perempuan">Perempuan</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Tanggal Lahir</label>
                <input type="date" name="ttl" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Umur</label>
                <input type="number" name="umur" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">No HP</label>
                <input type="text" name="no_hp" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">NIK</label>
                <input type="text" name="nik" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Alamat</label>
                <input type="text" name="alamat" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
              </div>
            </div>
            <button type="submit" name="register" class="btn btn-primary w-100 mt-3">Daftar</button>
          </form>
          <p class="text-center mt-3">Sudah punya akun? <a href="login.php">Login disini</a></p>
          <p class="text-center"><a href="../index.php">← Kembali ke Beranda</a></p>
        </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
