<?php
session_start();
include '../koneksi.php'; // Pastikan path ini benar (satu folder dengan index.php)

// Cek Login Konselor (Pastikan session role sudah di-set saat login)
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'konselor') {
    header("Location: ../index.php");
    exit;
}

$id_sesi = $_GET['id_sesi'] ?? 0;

// Ambil Info Sesi & Nama Pasien (User)
$q = "SELECT s.*, u.nama_panjang
      FROM sesi_konsultasi s 
      JOIN users u ON s.id_user = u.id_user 
      WHERE s.id_sesi = ?";

$stmt = $conn->prepare($q);
$stmt->bind_param("i", $id_sesi);
$stmt->execute();
$sesi = $stmt->get_result()->fetch_assoc();

if (!$sesi) {
    echo "<script>alert('Sesi tidak ditemukan.'); window.location='konselor_dashboard.php';</script>";
    exit;
}

// Kirim Pesan
if (isset($_POST['pesan'])) {
    $pesan = trim($_POST['pesan']);
    if (!empty($pesan)) {
        $stmt = $conn->prepare("INSERT INTO chat (id_sesi, sender_role, pesan) VALUES (?, 'konselor', ?)");
        $stmt->bind_param("is", $id_sesi, $pesan);
        $stmt->execute();
        header("Location: konselor_chat.php?id_sesi=$id_sesi");
        exit();
    }
}

// Ambil Chat
$stmt_chat = $conn->prepare("SELECT * FROM chat WHERE id_sesi = ? ORDER BY waktu ASC");
$stmt_chat->bind_param("i", $id_sesi);
$stmt_chat->execute();
$chats = $stmt_chat->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chat dengan Pasien - Counselink</title>

<link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<style>
    /* === COUNSELINK THEME CHAT (VERSI KONSELOR) === */
    body { 
        font-family: 'Josefin Sans', sans-serif; 
        background-color: #f0f2f5; 
        height: 100vh; 
        display: flex; 
        flex-direction: column; 
        margin: 0;
    }

    /* Header Gradient */
    .chat-header { 
        background: linear-gradient(90deg, #7DC534, #36A6DB); 
        color: white; 
        padding: 15px 20px; 
        display: flex; 
        align-items: center; 
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        position: sticky;
        top: 0;
        z-index: 100;
    }
    
    .back-btn {
        color: rgba(255,255,255,0.8);
        font-size: 1.5rem;
        text-decoration: none;
        transition: 0.3s;
        margin-right: 15px;
    }
    .back-btn:hover { color: #fff; transform: translateX(-3px); }

    .profile-icon {
        width: 45px; height: 45px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem; color: #fff;
        margin-right: 12px;
        border: 2px solid rgba(255,255,255,0.3);
        overflow: hidden;
    }
    .profile-icon img { width: 100%; height: 100%; object-fit: cover; }

    /* Chat Area */
    .chat-area { 
        flex: 1; 
        overflow-y: auto; 
        padding: 20px; 
        display: flex; 
        flex-direction: column; 
        gap: 12px; 
        background-color: #eef2f5; 
    }

    /* Chat Bubbles */
    .bubble { 
        padding: 12px 18px; 
        border-radius: 18px; 
        max-width: 75%; 
        font-size: 1rem; 
        line-height: 1.4;
        position: relative;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        word-wrap: break-word;
    }

    /* Konselor Bubble (Right - Sender) - Blue Gradient */
    /* Di sini 'konselor' adalah pengirim, jadi posisinya di KANAN */
    .bubble.konselor { 
        align-self: flex-end; 
        background: linear-gradient(135deg, #36A6DB, #008AAD); 
        color: white; 
        border-bottom-right-radius: 4px;
        border: none;
    }

    /* User Bubble (Left - Receiver) - White */
    /* Di sini 'user' adalah penerima, jadi posisinya di KIRI */
    .bubble.user { 
        align-self: flex-start; 
        background: #ffffff; 
        color: #333; 
        border-bottom-left-radius: 4px;
        border: 1px solid #e0e0e0;
    }

    /* Timestamp */
    .time { 
        font-size: 0.7rem; 
        display: block; 
        text-align: right; 
        margin-top: 5px; 
        opacity: 0.8;
    }
    .bubble.user .time { color: #888; }
    .bubble.konselor .time { color: rgba(255,255,255,0.9); }

    /* Input Area */
    .input-area { 
        background: #fff; 
        padding: 15px 20px; 
        display: flex; 
        gap: 12px; 
        align-items: center;
        border-top: 1px solid #e0e0e0;
        box-shadow: 0 -2px 10px rgba(0,0,0,0.03);
    }
    .input-area input { 
        border-radius: 25px; 
        background-color: #f8f9fa;
        border: 1px solid #ddd;
        padding: 12px 20px;
    }
    .input-area input:focus {
        box-shadow: none;
        border-color: #36A6DB;
        background-color: #fff;
    }
    .btn-send { 
        background: linear-gradient(135deg, #7DC534, #36A6DB);
        color: white; 
        border: none;
        border-radius: 50%;
        width: 48px; height: 48px;
        display: flex; align-items: center; justify-content: center;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-send:hover { 
        transform: scale(1.1); 
        box-shadow: 0 4px 10px rgba(54, 166, 219, 0.3);
    }
</style>
</head>
<body>

<div class="chat-header">
    <a href="konselor_dashboard.php" class="back-btn"><i class="bi bi-arrow-left"></i></a>
    
    <div class="profile-icon">
        <?php if(!empty($sesi['foto']) && file_exists('uploads/'.$sesi['foto'])): ?>
            <img src="uploads/<?php echo htmlspecialchars($sesi['foto']); ?>" alt="Pasien">
        <?php else: ?>
            <i class="bi bi-person-fill"></i>
        <?php endif; ?>
    </div>
    
    <div style="line-height: 1.2;">
        <h5 class="m-0 fw-bold" style="font-size: 1.1rem;"><?php echo htmlspecialchars($sesi['nama_panjang']); ?></h5>
        <small style="font-size: 0.85rem; opacity: 0.9;">
            Pasien • <span class="text-warning">● Online</span>
        </small>
    </div>
</div>

<div class="chat-area" id="chatBox">
    <div class="text-center my-3">
        <span class="badge bg-white text-secondary border py-2 px-3 rounded-pill fw-normal shadow-sm">
            <i class="bi bi-shield-lock-fill me-1"></i> Ruang konsultasi aman & privat.
        </span>
    </div>

    <?php 
    // Tampilkan chat
    if ($chats->num_rows > 0) {
        while($c = $chats->fetch_assoc()): ?>
            <div class="bubble <?php echo $c['sender_role']; ?>">
                <?php echo nl2br(htmlspecialchars($c['pesan'])); ?>
                <span class="time">
                    <?php echo date('H:i', strtotime($c['waktu'])); ?>
                    <?php if($c['sender_role'] == 'konselor'): ?>
                        <i class="bi bi-check2-all ms-1"></i>
                    <?php endif; ?>
                </span>
            </div>
        <?php endwhile; 
    } else { ?>
        <div class="text-center mt-5 opacity-50">
            <i class="bi bi-chat-text-fill" style="font-size: 3rem; color: #ccc;"></i>
            <p class="mt-2">Belum ada pesan. Sapa pasien Anda sekarang!</p>
        </div>
    <?php } ?>
</div>

<form method="POST" class="input-area">
    <input type="text" name="pesan" class="form-control" placeholder="Tulis pesan balasan..." required autocomplete="off" autofocus>
    <button type="submit" class="btn-send">
        <i class="bi bi-send-fill fs-5"></i>
    </button>
</form>

<script>
    // Auto scroll ke bawah
    var chatBox = document.getElementById("chatBox");
    chatBox.scrollTop = chatBox.scrollHeight;
</script>

</body>
</html>