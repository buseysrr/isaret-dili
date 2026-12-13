<?php
session_start();
require_once 'config.php';

if(isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error   = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username         = trim($_POST['username']);
    $email            = trim($_POST['email']);
    $password         = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Şifreler eşleşmiyor!";
    } elseif (strlen($password) < 6) {
        $error = "Şifre en az 6 karakter olmalıdır!";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->rowCount() > 0) {
            $error = "Bu kullanıcı adı zaten kullanılıyor!";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $error = "Bu e-posta adresi zaten kayıtlı!";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt   = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
                try {
                    $stmt->execute([$username, $email, $hashed]);
                    $success = "Kayıt başarılı! Yönlendiriliyorsunuz...";
                    header("refresh:2;url=login.php");
                } catch(PDOException $e) {
                    $error = "Kayıt sırasında bir hata oluştu.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - İşaret Dili</title>
    <meta name="description" content="İşaret Dili platformuna ücretsiz kayıt olun.">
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
        <i class="fas fa-star"></i> Ücretsiz Üyelik
      </div>

      <h1 class="auth-title">Kayıt Ol</h1>
      <p class="auth-subtitle">İşaret dilini öğrenme yolculuğuna başla</p>

      <?php if($error): ?>
        <div class="auth-alert error">
          <i class="fas fa-exclamation-circle"></i>
          <?php echo htmlspecialchars($error); ?>
        </div>
      <?php endif; ?>
      <?php if($success): ?>
        <div class="auth-alert success">
          <i class="fas fa-check-circle"></i>
          <?php echo htmlspecialchars($success); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="register.php" class="auth-form">

        <div class="auth-form-group">
          <label>Kullanıcı Adı</label>
          <div class="auth-input-wrap">
            <input type="text" name="username" placeholder="kullanici_adi" required
                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            <i class="fas fa-user"></i>
          </div>
        </div>

        <div class="auth-form-group">
          <label>E-posta Adresi</label>
          <div class="auth-input-wrap">
            <input type="email" name="email" placeholder="ornek@email.com" required
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            <i class="fas fa-envelope"></i>
          </div>
        </div>

        <div class="auth-form-group">
          <label>Şifre</label>
          <div class="auth-input-wrap">
            <input type="password" id="reg-password" name="password" placeholder="En az 6 karakter" required>
            <i class="fas fa-lock"></i>
          </div>
        </div>

        <div class="auth-form-group">
          <label>Şifre Tekrar</label>
          <div class="auth-input-wrap">
            <input type="password" id="reg-confirm" name="confirm_password" placeholder="Şifreyi tekrar girin" required>
            <i class="fas fa-lock"></i>
          </div>
          <div id="pw-match" style="font-size:0.78rem;margin-top:0.4rem;display:none;"></div>
        </div>

        <button type="submit" class="auth-btn" id="reg-btn">
          <i class="fas fa-user-plus" style="margin-right:0.5rem;"></i>
          Kayıt Ol
        </button>

      </form>

      <div class="auth-divider"><span>zaten hesabın var mı?</span></div>

      <div class="auth-links-row">
        <a href="login.php"><i class="fas fa-sign-in-alt" style="margin-right:0.3rem;"></i>Giriş Yap →</a>
      </div>

    </div><!-- /.auth-card -->

  </div>
</main>

<?php include 'footer.php'; ?>

<script>
  const pw  = document.getElementById('reg-password');
  const cpw = document.getElementById('reg-confirm');
  const msg = document.getElementById('pw-match');

  function checkMatch() {
    if (!cpw.value) { msg.style.display='none'; return; }
    msg.style.display = 'block';
    if (pw.value === cpw.value) {
      msg.innerHTML = '<span style="color:#6ee7b7"><i class="fas fa-check-circle"></i> Şifreler eşleşiyor</span>';
      cpw.style.borderColor = 'rgba(16,185,129,0.5)';
    } else {
      msg.innerHTML = '<span style="color:#fca5a5"><i class="fas fa-times-circle"></i> Şifreler eşleşmiyor</span>';
      cpw.style.borderColor = 'rgba(239,68,68,0.5)';
    }
  }

  pw.addEventListener('input', checkMatch);
  cpw.addEventListener('input', checkMatch);

    document.querySelector('form').addEventListener('submit', function(e) {
    if (pw.value !== cpw.value) {
      e.preventDefault();
      return;
    }
    const btn = document.getElementById('reg-btn');
    btn.innerHTML = '<i class=""fas fa-spinner fa-spin"" style=""margin-right:0.5rem;""></i>Kayıt yapılıyor...';
    setTimeout(() => btn.disabled = true, 10);
  });
</script>
</body>
</html>