<?php
session_start();
require_once 'config.php';

if(isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header("Location: index.php");
        exit();
    } else {
        $error = "Geçersiz kullanıcı adı veya şifre!";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - İşaret Dili</title>
    <meta name="description" content="İşaret Dili platformuna giriş yapın.">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<?php include 'header.php'; ?>

<main>
  <div class="auth-page-wrapper">

    <div class="auth-card">

      <div class="auth-logo">
        <img src="images/logo.png" alt="İşaret Dili Logo">
      </div>

      <div class="badge-gradient" style="display:flex;justify-content:center;margin-bottom:1rem;">
        <i class="fas fa-hand-paper"></i> Platforma Hoş Geldiniz
      </div>

      <h1 class="auth-title">Giriş Yap</h1>
      <p class="auth-subtitle">Hesabınıza giriş yaparak öğrenmeye devam edin</p>

      <?php if($error): ?>
        <div class="auth-alert error">
          <i class="fas fa-exclamation-circle"></i>
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" class="auth-form">

        <div class="auth-form-group">
          <label for="username"><i class="fas fa-user" style="margin-right:0.4rem;"></i>Kullanıcı Adı</label>
          <div class="auth-input-wrap">
            <input type="text" id="username" name="username" placeholder="kullanici_adi" required autocomplete="username">
            <i class="fas fa-user"></i>
          </div>
        </div>

        <div class="auth-form-group">
          <label for="password"><i class="fas fa-lock" style="margin-right:0.4rem;"></i>Şifre</label>
          <div class="auth-input-wrap">
            <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
            <i class="fas fa-lock"></i>
          </div>
          <a href="forgot-password.php" class="auth-forgot">Şifremi unuttum →</a>
        </div>

        <button type="submit" class="auth-btn" id="login-btn">
          <i class="fas fa-sign-in-alt" style="margin-right:0.5rem;"></i>
          Giriş Yap
        </button>

      </form>

      <div class="auth-divider"><span>veya</span></div>

      <div class="auth-links-row">
        Henüz hesabınız yok mu?
        <a href="register.php"> Kayıt Ol →</a>
      </div>

    </div><!-- /.auth-card -->

  </div>
</main>

<?php include 'footer.php'; ?>

<script>
  document.querySelector('form').addEventListener('submit', function() {
    const btn = document.getElementById('login-btn');
    btn.innerHTML = '<i class=""fas fa-spinner fa-spin"" style=""margin-right:0.5rem;""></i>Giriş yapılıyor...';
    setTimeout(() => btn.disabled = true, 10);
  });
</script>
</body>
</html>