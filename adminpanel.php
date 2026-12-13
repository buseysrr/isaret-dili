<?php
session_start();
require_once '../config.php';


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? AND role = 'admin'");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_role'] = $admin['role'];
    } else {
        $error = "Geçersiz kullanıcı adı veya şifre!";
    }
}


if (!isset($_SESSION['admin_id'])) {
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Girişi - İşaret Dili Çeviri</title>
        <link rel="stylesheet" href="../style.css">
    </head>
    <body class="dark-theme">
        <div class="auth-container">
            <h2>Admin Girişi</h2>
            <?php if(isset($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="username">Kullanıcı Adı:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Şifre:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" name="login" class="btn-primary">Giriş Yap</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $user_id = $_POST['user_id'];
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$new_password, $user_id]);
    header("Location: adminpanel.php?msg=pass_updated");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    header("Location: adminpanel.php?msg=user_deleted");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_blog_status'])) {
    $blog_id = $_POST['blog_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE blogs SET status = ? WHERE id = ?");
    $stmt->execute([$status, $blog_id]);
    header("Location: adminpanel.php?msg=blog_updated");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_blog'])) {
    $blog_id = $_POST['blog_id'];
    $stmt = $conn->prepare("DELETE FROM blogs WHERE id = ?");
    $stmt->execute([$blog_id]);
    header("Location: adminpanel.php?msg=blog_deleted");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_ticket_status'])) {
    $ticket_id = $_POST['ticket_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    $stmt->execute([$status, $ticket_id]);
    header("Location: adminpanel.php?msg=ticket_updated");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_ticket'])) {
    $ticket_id = $_POST['ticket_id'];
    $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    header("Location: adminpanel.php?msg=ticket_deleted");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_message_status'])) {
    $msg_id = $_POST['msg_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    $stmt->execute([$status, $msg_id]);
    header("Location: adminpanel.php?msg=msg_updated");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_message'])) {
    $msg_id = $_POST['msg_id'];
    $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ?");
    $stmt->execute([$msg_id]);
    header("Location: adminpanel.php?msg=msg_deleted");
    exit();
}





$stats = [];
$stats['users'] = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['blogs'] = $conn->query("SELECT COUNT(*) FROM blogs")->fetchColumn();
$stats['tickets_pending'] = $conn->query("SELECT COUNT(*) FROM tickets WHERE status = 0")->fetchColumn();
$stats['tickets_total'] = $conn->query("SELECT COUNT(*) FROM tickets")->fetchColumn();


$stmt = $conn->prepare("SELECT b.*, u.username FROM blogs b JOIN users u ON b.user_id = u.id ORDER BY b.created_at DESC");
$stmt->execute();
$blogs = $stmt->fetchAll();


$stmt = $conn->prepare("SELECT t.*, u.username FROM tickets t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC");
$stmt->execute();
$tickets = $stmt->fetchAll();


$stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC");
$stmt->execute();
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - İşaret Dili Çeviri</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .admin-section {
            display: none;
            animation: fadeIn 0.3s;
        }
        .admin-section.active {
            display: block;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        
        .modal {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 100%;
            max-width: 400px;
            background: #2c2c54; 
            padding: 20px;
            border-radius: 12px;
            z-index: 1000;
            box-shadow: 0 0 20px rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .modal h3 {
            margin-top: 0;
            color: #fff;
        }
        .modal-overlay {
            display: none;
            position: fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:999;
        }
        .btn-group { display: flex; gap: 5px; }
    </style>
</head>
<body class="dark-theme">
    <header>
        <div class="logo">
            <a href="../index.php">
                <img src="../images/logo.png" alt="Logo">
            </a>
        </div>
        <nav>
            <ul>
                <li><a href="../index.php">Ana Sayfa</a></li>
                <li><a href="logout.php">Çıkış (<?php echo $_SESSION['admin_username']; ?>)</a></li>
            </ul>
        </nav>
    </header>

    <main class="admin-container">
        <h1>Yönetim Paneli</h1>

        
        <div class="admin-dashboard-stats">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3><?php echo $stats['users']; ?></h3>
                <p>Toplam Kullanıcı</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-blog"></i>
                <h3><?php echo $stats['blogs']; ?></h3>
                <p>Blog Yazısı</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-ticket-alt"></i>
                <h3><?php echo $stats['tickets_pending']; ?></h3>
                <p>Bekleyen Destek</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-envelope"></i>
                <h3><?php echo $stats['tickets_total']; ?></h3>
                <p>Toplam Talep</p>
            </div>
        </div>


        <div class="admin-tabs">
            <button class="tab-btn active" onclick="openTab('users')">Kullanıcılar</button>
            <button class="tab-btn" onclick="openTab('blogs')">Blog Yazıları</button>
            <button class="tab-btn" onclick="openTab('tickets')">Destek Talepleri</button>
        </div>

        
        <section id="users" class="admin-section active">
            <h2>Kullanıcılar</h2>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Kullanıcı Adı</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Tarih</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="role-badge <?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn-action edit" onclick="showChangePasswordModal(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-key" title="Şifre Değiştir"></i>
                                </button>
                                <?php if ($user['id'] != $_SESSION['admin_id']): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Silmek istediğine emin misin?');">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <input type="hidden" name="delete_user" value="1">
                                    <button class="btn-action delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        
        <section id="blogs" class="admin-section">
            <h2>Blog Yazıları</h2>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Başlık</th>
                            <th>Yazar</th>
                            <th>Durum</th>
                            <th>Tarih</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blogs as $blog): ?>
                        <tr>
                            <td><?php echo $blog['id']; ?></td>
                            <td><?php echo htmlspecialchars($blog['title']); ?></td>
                            <td><?php echo htmlspecialchars($blog['username']); ?></td>
                            <td>
                                <span class="status-badge <?php 
                                    echo $blog['status'] == 1 ? 'answered' : 
                                        ($blog['status'] == 0 ? 'pending' : 'rejected'); 
                                ?>">
                                    <?php 
                                    echo $blog['status'] == 1 ? 'Onaylı' : 
                                        ($blog['status'] == 0 ? 'Beklemede' : 'Reddedildi'); 
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($blog['created_at'])); ?></td>
                            <td class="btn-group">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="blog_id" value="<?php echo $blog['id']; ?>">
                                    <input type="hidden" name="status" value="1">
                                    <input type="hidden" name="update_blog_status" value="1">
                                    <button class="btn-action approve"><i class="fas fa-check"></i></button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="blog_id" value="<?php echo $blog['id']; ?>">
                                    <input type="hidden" name="status" value="-1">
                                    <input type="hidden" name="update_blog_status" value="1">
                                    <button class="btn-action reject"><i class="fas fa-times"></i></button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Silmek istiyor musunuz?');">
                                    <input type="hidden" name="blog_id" value="<?php echo $blog['id']; ?>">
                                    <input type="hidden" name="delete_blog" value="1">
                                    <button class="btn-action delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        
        <section id="tickets" class="admin-section">
            <h2>Destek Talepleri</h2>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Konu</th>
                            <th>Gönderen</th>
                            <th>Durum</th>
                            <th>Tarih</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><?php echo $ticket['id']; ?></td>
                            <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['username']); ?></td>
                            <td>
                                <span class="status-badge <?php 
                                    echo $ticket['status'] == 1 ? 'answered' : 
                                        ($ticket['status'] == 0 ? 'pending' : 'rejected'); 
                                ?>">
                                    <?php 
                                    echo $ticket['status'] == 1 ? 'Çözüldü' : 
                                        ($ticket['status'] == 0 ? 'Beklemede' : 'Kapatıldı'); 
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?></td>
                            <td class="btn-group">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                    <input type="hidden" name="status" value="1">
                                    <input type="hidden" name="update_ticket_status" value="1">
                                    <button class="btn-action approve"><i class="fas fa-check"></i></button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Silmek istiyor musunuz?');">
                                    <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                    <input type="hidden" name="delete_ticket" value="1">
                                    <button class="btn-action delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        
        <section id="messages" class="admin-section">
            <h2>Destek Talepleri (İletişim)</h2>
            <p style="color:var(--text-muted); font-size:0.85rem; margin-bottom:1rem;">Bu sekmede tüm destek talepleri listelenmektedir.</p>
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Gönderen</th>
                            <th>Konu</th>
                            <th>Açıklama</th>
                            <th>Durum</th>
                            <th>Tarih</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><?php echo $ticket['id']; ?></td>
                            <td><?php echo htmlspecialchars($ticket['username']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                            <td><?php echo substr(htmlspecialchars($ticket['description']), 0, 60) . '...'; ?></td>
                            <td>
                                <span class="status-badge <?php 
                                    echo $ticket['status'] == 1 ? 'answered' : 
                                        ($ticket['status'] == 0 ? 'pending' : 'rejected'); 
                                ?>">
                                    <?php 
                                    echo $ticket['status'] == 1 ? 'Çözüldü' : 
                                        ($ticket['status'] == 0 ? 'Beklemede' : 'Kapatıldı'); 
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?></td>
                            <td class="btn-group">
                                <?php if($ticket['status'] == 0): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="msg_id" value="<?php echo $ticket['id']; ?>">
                                    <input type="hidden" name="status" value="1">
                                    <input type="hidden" name="update_message_status" value="1">
                                    <button class="btn-action approve" title="Çözüldü İşaretle"><i class="fas fa-check-double"></i></button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Silmek istiyor musunuz?');">
                                    <input type="hidden" name="msg_id" value="<?php echo $ticket['id']; ?>">
                                    <input type="hidden" name="delete_message" value="1">
                                    <button class="btn-action delete" title="Sil"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    
    <div id="passwordModal" class="modal">
        <h3>Şifre Değiştir</h3>
        <form method="POST">
            <input type="hidden" name="user_id" id="changePasswordUserId">
            <input type="hidden" name="change_password" value="1">
            <div class="form-group">
                <label for="new_password">Yeni Şifre:</label>
                <input type="password" id="new_password" name="new_password" required style="width: 100%; padding: 10px; margin-bottom: 10px; background: #333; border: 1px solid #444; color: #fff;">
            </div>
            <button type="submit" class="btn-primary">Şifreyi Değiştir</button>
            <button type="button" onclick="closePasswordModal()" class="btn-secondary" style="background: #666; width: 100%;">İptal</button>
        </form>
    </div>

    <script>
        function openTab(tabName) {
            
            document.querySelectorAll('.admin-section').forEach(sec => sec.classList.remove('active'));
            
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            
            
            document.getElementById(tabName).classList.add('active');
            
            event.currentTarget.classList.add('active');
        }

        function showChangePasswordModal(userId) {
            document.getElementById('changePasswordUserId').value = userId;
            document.getElementById('passwordModal').style.display = 'block';
        }

        function closePasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
        }

        
        window.onclick = function(event) {
            if (event.target == document.getElementById('passwordModal')) {
                closePasswordModal();
            }
        }
    </script>
</body>
</html>