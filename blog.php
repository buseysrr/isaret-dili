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
    $title = $_POST['title'];
    $content = $_POST['content'];
    $user_id = $_SESSION['user_id'];
    
    
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    $status = ($user['role'] == 'admin') ? 1 : 0;
    
    $stmt = $conn->prepare("INSERT INTO blogs (user_id, title, content, status) VALUES (?, ?, ?, ?)");
    
    try {
        $stmt->execute([$user_id, $title, $content, $status]);
        $success = "Blog yazısı başarıyla eklendi!" . ($status == 0 ? " Admin onayı bekleniyor." : "");
    } catch(PDOException $e) {
        $error = "Blog yazısı eklenirken bir hata oluştu: " . $e->getMessage();
    }
}


$query = "SELECT b.*, u.username as author, u.role as user_role 
          FROM blogs b 
          JOIN users u ON b.user_id = u.id 
          WHERE b.status = 1 OR b.user_id = ? 
          ORDER BY b.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$posts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - İşaret Dili Çeviri</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dark-theme">
    <?php include 'header.php'; ?>

    <main class="blog-container">
        <div class="blog-form-section">
            <h2>Yeni Blog Yazısı</h2>
            <?php if($success): ?>
                <div class='success-message'><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class='error-message'><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="blog.php" class="blog-form">
                <div class="form-group">
                    <label for="title">Başlık:</label>
                    <input type="text" id="title" name="title" required>
                </div>

                <div class="form-group">
                    <label for="content">İçerik:</label>
                    <textarea id="content" name="content" rows="6" required></textarea>
                </div>

                <button type="submit" class="btn-primary">Blog Yazısı Ekle</button>
            </form>
        </div>

        <div class="blog-posts-section">
            <h2>Blog Yazıları</h2>
            <div class="blog-posts">
                <?php if(empty($posts)): ?>
                    <div class="no-posts">Henüz blog yazısı bulunmamaktadır.</div>
                <?php else: ?>
                    <?php foreach($posts as $post): ?>
                        <div class="blog-post">
                            <div class="post-header">
                                <div class="post-meta-top">
                                    <span class="author">
                                        <i class="fas fa-user-circle"></i>
                                        <?php echo htmlspecialchars($post['author']); ?>
                                        <?php if($post['user_role'] == 'admin'): ?>
                                            <span class="role-badge admin">Admin</span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="date">
                                        <?php echo date('d.m.Y H:i', strtotime($post['created_at'])); ?>
                                    </span>
                                </div>
                                <h3><?php echo htmlspecialchars($post['title']); ?></h3>
                            </div>
                            
                            <div class="post-content">
                                <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                            </div>

                            <div class="post-footer">
                                <?php if($post['status'] == 0): ?>
                                    <span class="status-badge pending">Onay Bekliyor</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html> 