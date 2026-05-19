<?php
session_start();
include '../koneksi.php';

// Pastikan form disubmit
if (isset($_POST['register'])) {
    // Ambil semua data dari form
    $nama_panjang = $_POST['nama_panjang'];
    $nik = $_POST['nik'];
    $tgl_lahir = $_POST['tgl_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $no_telepon = $_POST['no_telepon'];
    $email = $_POST['email'];
    $alamat = $_POST['alamat'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 1. Validasi konfirmasi password di sisi server
    if ($password !== $confirm_password) {
        $error_msg = urlencode("Password dan konfirmasi tidak cocok!");
        header("Location: index.php?status=reg_failed&error_msg=$error_msg");
        exit();
    }
    
    // 2. Validasi NIK (harus angka dan 16 digit)
    if (!is_numeric($nik) || strlen($nik) != 16) {
        $error_msg = urlencode("NIK harus 16 digit angka!");
        header("Location: index.php?status=reg_failed&error_msg=$error_msg");
        exit();
    }

    // 3. Cek apakah username, email, atau NIK sudah ada
    // (Asumsi NIK dan Email juga unik)
    $check_stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ? OR email = ? OR nik = ?");
    $check_stmt->bind_param("sss", $username, $email, $nik);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        // Jika sudah ada, redirect kembali dengan pesan error
        $check_stmt->close();
        $error_msg = urlencode("Username, Email, atau NIK sudah terdaftar!");
        header("Location: ../index.php?status=reg_failed&error_msg=$error_msg");
        exit();
    }
    $check_stmt->close();

    // 4. Jika semua validasi lolos, hash password dan masukkan data
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $insert_stmt = $conn->prepare("INSERT INTO users (nama_panjang, nik, ttl, gender, no_hp, email, alamat, username, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    // s = string
    $insert_stmt->bind_param("sssssssss", 
        $nama_panjang, 
        $nik, 
        $tgl_lahir, 
        $jenis_kelamin, 
        $no_telepon, 
        $email, 
        $alamat, 
        $username, 
        $hashed_password
    );

    if ($insert_stmt->execute()) {
        // Jika berhasil, redirect dengan pesan sukses
        $insert_stmt->close();
        header("Location: ../index.php?status=reg_success");
        exit();
    } else {
        // Jika gagal karena alasan lain
        $insert_stmt->close();
        $error_msg = urlencode("Terjadi kesalahan pada server. Coba lagi nanti.");
        header("Location: ../index.php?status=reg_failed&error_msg=$error_msg");
        exit();
    }
} else {
    // Jika file diakses langsung tanpa submit form, kembalikan ke index
    header("Location: ../index.php");
    exit();
}
?>