<?php
session_start();
require_once 'config.php';

if(isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';
$step = 1;
$verified_user_id = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['verify_user'])) {
        $username = trim($_POST['username']);
        $email    = trim($_POST['email']);

        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND email = ?");
        $stmt->execute([$username, $email]);

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch();
            $verified_user_id = $user['id'];
            $step = 2;
        } else {
            $error = "Kullanıcı adı veya e-posta adresi hatalı!";
        }

    } elseif (isset($_POST['reset_password'])) {
        $user_id          = $_POST['user_id'];
        $new_password     = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $error = "Şifreler eşleşmiyor!";
            $step  = 2;
            $verified_user_id = $user_id;
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt   = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed, $user_id])) {
                $success = "Şifreniz başarıyla değişti! Giriş sayfasına yönlendiriliyorsunuz...";
                header("refresh:3;url=login.php");
                $step = 3;
            } else {
                $error = "Bir hata oluştu, tekrar deneyin.";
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
    <title>Şifremi Unuttum - İşaret Dili</title>
    <meta name="description" content="İşaret Dili şifre sıfırlama sayfası.">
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

      <!-- Step indicator -->
      <div style="display:flex;justify-content:center;gap:0.5rem;margin-bottom:1.8rem;">
        <?php
          $steps = [
            ['icon'=>'fa-envelope','label'=>'Doğrula'],
            ['icon'=>'fa-lock','label'=>'Şifre Belirle'],
            ['icon'=>'fa-check','label'=>'Tamam'],
          ];
          foreach($steps as $i => $s):
            $active  = ($step == $i+1) ? 'background:linear-gradient(135deg,#7c3aed,#a855f7);color:#fff;border-color:transparent;' : '';
            $done    = ($step > $i+1) ? 'background:rgba(16,185,129,0.15);color:#6ee7b7;border-color:rgba(16,185,129,0.3);' : '';
            $style   = $active ?: ($done ?: 'background:rgba(255,255,255,0.04);color:var(--text-muted);border-color:rgba(255,255,255,0.08);');
        ?>
        <div style="display:flex;flex-direction:column;align-items:center;gap:0.3rem;">
          <div style="width:40px;height:40px;border-radius:12px;border:1px solid;display:flex;align-items:center;justify-content:center;font-size:0.9rem;transition:all 0.3s;<?php echo $style; ?>">
            <?php if($step > $i+1): ?><i class="fas fa-check"></i><?php else: ?><i class="fas <?php echo $s['icon']; ?>"></i><?php endif; ?>
          </div>
          <span style="font-size:0.68rem;color:var(--text-muted);letter-spacing:0.5px;"><?php echo $s['label']; ?></span>
        </div>
        <?php if($i < 2): ?>
          <div style="flex:1;height:1px;background:rgba(255,255,255,0.06);margin-top:20px;"></div>
        <?php endif; ?>
        <?php endforeach; ?>
      </div>

      <?php if($step == 3): ?>
        <h1 class="auth-title">Başarılı! 🎉</h1>
        <p class="auth-subtitle">Şifreniz başarıyla güncellendi.</p>
        <div class="auth-alert success">
          <i class="fas fa-check-circle"></i>
          <?php echo htmlspecialchars($success); ?>
        </div>
        <a href="login.php" class="auth-btn" style="display:block;text-align:center;text-decoration:none;padding:0.95rem;">
          <i class="fas fa-sign-in-alt" style="margin-right:0.5rem;"></i>Giriş Yap
        </a>

      <?php else: ?>
        <h1 class="auth-title">
          <?php echo $step == 1 ? 'Şifremi Unuttum' : 'Yeni Şifre Belirle'; ?>
        </h1>
        <p class="auth-subtitle">
          <?php echo $step == 1
            ? 'Hesabınızı doğrulamak için bilgilerinizi girin'
            : 'Güçlü bir şifre seçin'; ?>
        </p>

        <?php if($error): ?>
          <div class="auth-alert error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
          </div>
        <?php endif; ?>

        <?php if($step == 1): ?>
          <form method="POST" class="auth-form">
            <div class="auth-form-group">
              <label>Kullanıcı Adı</label>
              <div class="auth-input-wrap">
                <input type="text" name="username" placeholder="Kullanıcı adınızı girin" required>
                <i class="fas fa-user"></i>
              </div>
            </div>
            <div class="auth-form-group">
              <label>E-posta Adresi</label>
              <div class="auth-input-wrap">
                <input type="email" name="email" placeholder="ornek@email.com" required>
                <i class="fas fa-envelope"></i>
              </div>
            </div>
            <button type="submit" name="verify_user" class="auth-btn">
              <i class="fas fa-search" style="margin-right:0.5rem;"></i>Hesabı Doğrula
            </button>
          </form>

        <?php elseif($step == 2): ?>
          <form method="POST" class="auth-form">
            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($verified_user_id); ?>">
            <div class="auth-form-group">
              <label>Yeni Şifre</label>
              <div class="auth-input-wrap">
                <input type="password" id="np" name="new_password" placeholder="En az 6 karakter" required>
                <i class="fas fa-lock"></i>
              </div>
            </div>
            <div class="auth-form-group">
              <label>Şifre Tekrar</label>
              <div class="auth-input-wrap">
                <input type="password" id="cp" name="confirm_password" placeholder="Şifreyi tekrar girin" required>
                <i class="fas fa-lock"></i>
              </div>
              <div id="pw-msg" style="font-size:0.78rem;margin-top:0.4rem;display:none;"></div>
            </div>
            <button type="submit" name="reset_password" class="auth-btn">
              <i class="fas fa-key" style="margin-right:0.5rem;"></i>Şifreyi Değiştir
            </button>
          </form>
        <?php endif; ?>
      <?php endif; ?>

      <div class="auth-links-row" style="margin-top:1.5rem;">
        <a href="login.php"><i class="fas fa-arrow-left" style="margin-right:0.3rem;"></i>Giriş sayfasına dön</a>
      </div>

    </div><!-- /.auth-card -->
  </div>
</main>

<?php include 'footer.php'; ?>

<script>
  const np  = document.getElementById('np');
  const cp  = document.getElementById('cp');
  const msg = document.getElementById('pw-msg');

  if(np && cp && msg) {
    function checkMatch() {
      if (!cp.value) { msg.style.display='none'; return; }
      msg.style.display = 'block';
      if (np.value === cp.value) {
        msg.innerHTML = '<span style="color:#6ee7b7"><i class="fas fa-check-circle"></i> Şifreler eşleşiyor</span>';
      } else {
        msg.innerHTML = '<span style="color:#fca5a5"><i class="fas fa-times-circle"></i> Şifreler eşleşmiyor</span>';
      }
    }
    np.addEventListener('input', checkMatch);
    cp.addEventListener('input', checkMatch);
  }
</script>
</body>
</html>
