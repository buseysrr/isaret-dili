<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['subject'];
    $description = $_POST['message'];
    $user_id = $_SESSION['user_id'];
    

    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    $status = ($user['role'] == 'admin') ? 1 : 0;
    
    $stmt = $conn->prepare("INSERT INTO tickets (user_id, title, description, status) VALUES (?, ?, ?, ?)");
    
    try {
        $stmt->execute([$user_id, $title, $description, $status]);
        $success = "Mesajınız başarıyla gönderildi!" . ($status == 0 ? " En kısa sürede size dönüş yapacağız." : "");
    } catch(PDOException $e) {
        $error = "Mesaj gönderilirken bir hata oluştu: " . $e->getMessage();
    }
}


$query = "SELECT t.*, u.username 
          FROM tickets t 
          JOIN users u ON t.user_id = u.id 
          WHERE t.user_id = ? 
          ORDER BY t.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$messages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İletişim - İşaret Dili Çeviri</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dark-theme">
    <?php include 'header.php'; ?>

    <main class="contact-container">
        <div class="contact-form-section">
            <h2>Destek Talebi Oluştur</h2>
            <?php if($success): ?>
                <div class='success-message'><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class='error-message'><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="contact.php" class="contact-form">
                <div class="form-group">
                    <label for="subject">Konu:</label>
                    <input type="text" id="subject" name="subject" required>
                </div>

                <div class="form-group">
                    <label for="message">Mesajınız:</label>
                    <textarea id="message" name="message" rows="6" required></textarea>
                </div>

                <button type="submit" class="btn-primary">Gönder</button>
            </form>
        </div>

        <div class="messages-section">
            <h2>Destek Taleplerim</h2>
            <div class="messages">
                <?php if(empty($messages)): ?>
                    <div class="no-messages">Henüz destek talebiniz bulunmamaktadır.</div>
                <?php else: ?>
                    <?php foreach($messages as $message): ?>
                        <div class="message">
                            <h3><?php echo htmlspecialchars($message['title']); ?></h3>
                            <div class="message-meta">
                                <span class="date">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('d.m.Y H:i', strtotime($message['created_at'])); ?>
                                </span>
                                <?php if($message['status'] == 0): ?>
                                    <span class="status-badge pending">Yanıt Bekliyor</span>
                                <?php else: ?>
                                    <span class="status-badge answered">Yanıtlandı</span>
                                <?php endif; ?>
                            </div>
                            <div class="message-content">
                                <?php echo nl2br(htmlspecialchars($message['description'])); ?>
                            </div>
                            <?php if($message['updated_at'] != $message['created_at']): ?>
                                <div class="message-update">
                                    <small>Son güncelleme: <?php echo date('d.m.Y H:i', strtotime($message['updated_at'])); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html> 