<?php
if(isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
}
?>
<header>
    <div class="logo">
        <a href="index.php">
            <img src="images/logo.png" alt="İşaret Dili Logo">
        </a>
    </div>

    <button class="hamburger" id="hamburger" aria-label="Menüyü aç/kapat">
      <span></span><span></span><span></span>
    </button>

    <nav id="main-nav">
        <ul>
            <li><a href="index.php"><i class="fas fa-home"></i> Anasayfa</a></li>
            <li><a href="game.php" class="game-link"><i class="fas fa-gamepad"></i> Oyun</a></li>
            <li><a href="memory.php" style="color:#06b6d4;background:rgba(6,182,212,0.08);border:1px solid rgba(6,182,212,0.2);border-radius:99px;"><i class="fas fa-th"></i> Hafıza</a></li>
            <li><a href="test.php" class="test-link"><i class="fas fa-tasks"></i> Test</a></li>
            <li><a href="leaderboard.php" style="color:#f59e0b;"><i class="fas fa-crown"></i> Sıralama</a></li>
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="notebook.php" class="notebook-link"><i class="fas fa-book"></i> Notlarım</a></li>
            <?php endif; ?>
            <li><a href="blog.php"><i class="fas fa-newspaper"></i> Blog</a></li>
            <li><a href="vision.php"><i class="fas fa-bullseye"></i> Amacımız</a></li>

            <?php if(isset($_SESSION['user_id'])): ?>
                <li class="user-menu">
                    <a href="#">
                      <i class="fas fa-user-circle"></i>
                      <?= htmlspecialchars($_SESSION['username']) ?>
                      <i class="fas fa-chevron-down" style="font-size:0.65rem;opacity:0.7;margin-left:0.2rem;"></i>
                    </a>
                    <ul class="dropdown">
                        <li><a href="profile.php"><i class="fas fa-id-card"></i> Profilim</a></li>
                        <li><a href="notebook.php"><i class="fas fa-book"></i> Not Defterim</a></li>
                        <li><a href="leaderboard.php"><i class="fas fa-crown"></i> Sıralama</a></li>
                        <?php if($_SESSION['role'] === 'admin'): ?>
                            <li><a href="admin/adminpanel.php" style="color:#f59e0b;"><i class="fas fa-shield-alt"></i> Admin Panel</a></li>
                        <?php endif; ?>
                        <li><a href="logout.php" style="color:#f87171;"><i class="fas fa-sign-out-alt"></i> Çıkış Yap</a></li>
                    </ul>
                </li>
            <?php else: ?>
                <li>
                  <a href="login.php" style="background:rgba(124,58,237,0.15);border:1px solid rgba(124,58,237,0.3);border-radius:99px;color:#c084fc;">
                    <i class="fas fa-sign-in-alt"></i> Giriş Yap
                  </a>
                </li>
                <li>
                  <a href="register.php" style="background:linear-gradient(135deg,#7c3aed,#a855f7);border-radius:99px;color:#fff;font-weight:600;">
                    <i class="fas fa-user-plus"></i> Kayıt Ol
                  </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</header>