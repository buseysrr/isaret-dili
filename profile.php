<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId  = $_SESSION['user_id'];
$success = '';
$error   = '';

// ─── Profil bilgilerini al ───────────────────────
$stmt = $conn->prepare("SELECT id, name, username, email, role, score, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// ─── Profil güncelle ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $name     = trim($_POST['name']);
    $bio      = trim($_POST['bio'] ?? '');

    if (empty($username) || empty($email) || empty($name)) {
        $error = "Lütfen zorunlu alanları doldurun.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $check->execute([$username, $email, $userId]);
        if ($check->rowCount() > 0) {
            $error = "Bu kullanıcı adı veya e-posta zaten kullanılıyor.";
        } else {
            $upd = $conn->prepare("UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?");
            if ($upd->execute([$name, $username, $email, $userId])) {
                $success = "Profil bilgilerin güncellendi! ✨";
                $_SESSION['username'] = $username;
                $user['name'] = $name; $user['username'] = $username; $user['email'] = $email;
            } else {
                $error = "Güncelleme sırasında hata oluştu.";
            }
        }
    }
}

// ─── Şifre değiştir ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $cur  = $_POST['current_password'];
    $new  = $_POST['new_password'];
    $conf = $_POST['confirm_password'];
    $pw   = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $pw->execute([$userId]);
    $hashed = $pw->fetchColumn();
    if (!password_verify($cur, $hashed)) {
        $error = "Mevcut şifre yanlış!";
    } elseif ($new !== $conf) {
        $error = "Yeni şifreler eşleşmiyor!";
    } elseif (strlen($new) < 6) {
        $error = "Yeni şifre en az 6 karakter olmalı.";
    } else {
        $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        $success = "Şifren başarıyla değiştirildi! 🔒";
    }
}

// ─── İstatistikler ──────────────────────────────
$testCount  = $conn->prepare("SELECT COUNT(*) FROM test_results WHERE user_id = ?");
$testCount->execute([$userId]); $testCnt = $testCount->fetchColumn();

$bestScore  = $conn->prepare("SELECT MAX(ROUND(score/total*100)) FROM test_results WHERE user_id = ? AND total > 0");
$bestScore->execute([$userId]); $bestPct = $bestScore->fetchColumn() ?? 0;

$notebookCnt = $conn->prepare("SELECT COUNT(*) FROM notebook WHERE user_id = ?");
$notebookCnt->execute([$userId]); $nbCnt = $notebookCnt->fetchColumn();

$searchCnt  = $conn->prepare("SELECT COUNT(*) FROM search_history WHERE user_id = ?");
$searchCnt->execute([$userId]); $srchCnt = $searchCnt->fetchColumn();

// ─── Son test sonuçları ──────────────────────────
$tests = $conn->prepare("SELECT level, score, total, completed_at FROM test_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 5");
$tests->execute([$userId]); $recentTests = $tests->fetchAll();

// ─── Rozet sistemi ───────────────────────────────
$badges = [];
if ($testCnt >= 1)    $badges[] = ['icon'=>'🎯','name'=>'İlk Test','desc'=>'İlk testini tamamladın'];
if ($testCnt >= 10)   $badges[] = ['icon'=>'🔥','name'=>'Test Kurdu','desc'=>'10 test çözdün'];
if ($bestPct >= 100)  $badges[] = ['icon'=>'💎','name'=>'Mükemmel','desc'=>'Bir testten tam puan'];
if ($bestPct >= 70)   $badges[] = ['icon'=>'⭐','name'=>'Yıldız','desc'=>'Test skoru %70+ '];
if (($user['score'] ?? 0) >= 100) $badges[] = ['icon'=>'🏆','name'=>'Puan Avcısı','desc'=>'100+ puan topladın'];
if ($nbCnt == 0 && $testCnt > 0) $badges[] = ['icon'=>'🧠','name'=>'Sıfır Hata','desc'=>'Not defteri bomboş!'];
if ($srchCnt >= 50)  $badges[] = ['icon'=>'🔍','name'=>'Meraklı','desc'=>'50+ kelime aradın'];

$levelNames  = ['baslangic'=>'Başlangıç','orta'=>'Orta','ileri'=>'İleri'];
$levelColors = ['baslangic'=>'#10b981',  'orta'=>'#f59e0b','ileri'=>'#ef4444'];

// Avatar harfi — 'name' alanı boş olabilir, null-safe kullan
$displayName  = !empty($user['name']) ? $user['name'] : $user['username'];
$avatarLetter = strtoupper(mb_substr($displayName, 0, 1, 'UTF-8'));
$avatarColors = ['#7c3aed','#0891b2','#059669','#d97706','#dc2626','#7c3aed'];
$avatarColor  = $avatarColors[abs(crc32($user['username'])) % count($avatarColors)];

// Türkçe tarih formatı
$trMonths = ['','Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
function trDate($dateStr) {
    global $trMonths;
    if (empty($dateStr) || $dateStr === '0000-00-00 00:00:00') return 'Bilinmiyor';
    $ts = strtotime($dateStr);
    if ($ts === false || $ts <= 0) return 'Bilinmiyor';
    return date('d', $ts) . ' ' . $trMonths[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil — <?= htmlspecialchars($user['username']) ?></title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .profile-page { max-width: 1100px; margin: 2.5rem auto; padding: 0 1.5rem; }

        /* Avatar */
        .profile-hero {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            padding: 3rem 2.5rem 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        .profile-hero::before {
            content:'';
            position:absolute; inset:0;
            background: linear-gradient(135deg, rgba(124,58,237,0.12) 0%, rgba(6,182,212,0.06) 100%);
            pointer-events:none;
        }
        .avatar-ring {
            width: 110px; height: 110px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            background: conic-gradient(var(--purple-primary), var(--cyan-accent), var(--purple-primary));
            padding: 3px;
            animation: spin 8s linear infinite;
        }
        .avatar-inner {
            width: 100%; height: 100%;
            border-radius: 50%;
            background: <?= $avatarColor ?>;
            display: flex; align-items:center; justify-content:center;
            font-size: 2.8rem; font-weight: 900;
            color: #fff;
            font-family: 'Outfit', sans-serif;
            animation: spin 8s linear infinite reverse;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .profile-name { font-size: 1.8rem; font-weight: 800; color: #fff; margin-bottom: 0.3rem; }
        .profile-role {
            display: inline-flex; align-items:center; gap:0.4rem;
            padding: 0.3rem 1rem; border-radius: 99px;
            font-size: 0.8rem; font-weight: 700; text-transform:uppercase; letter-spacing:1px;
            background: rgba(124,58,237,0.2); color: var(--purple-neon);
            border: 1px solid rgba(124,58,237,0.3);
            margin-bottom: 0.5rem;
        }
        .profile-joined { font-size:0.82rem; color:var(--text-muted); margin-top:0.5rem; }

        /* Stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin: 2rem 0 0;
        }
        .stat-mini {
            background: rgba(0,0,0,0.2);
            border-radius: 16px;
            padding: 1.2rem;
            text-align: center;
            border: 1px solid var(--glass-border);
            transition: all 0.3s;
        }
        .stat-mini:hover { border-color: var(--glass-border-bright); transform: translateY(-3px); }
        .stat-mini-num { font-size: 2rem; font-weight: 800; color: var(--purple-neon); }
        .stat-mini-label { font-size: 0.78rem; color: var(--text-muted); margin-top: 0.3rem; }

        /* Badges */
        .badges-grid { display:flex; flex-wrap:wrap; gap:0.8rem; margin-top:1rem; }
        .badge-chip {
            display:flex; align-items:center; gap:0.5rem;
            padding: 0.5rem 1.1rem;
            background: rgba(124,58,237,0.12);
            border: 1px solid rgba(124,58,237,0.25);
            border-radius: 99px;
            font-size: 0.85rem; color: var(--text-secondary);
            transition: all 0.25s;
            cursor: default;
            position: relative;
        }
        .badge-chip:hover { background:rgba(124,58,237,0.25); color:#fff; transform:scale(1.05); }
        .badge-chip .badge-icon { font-size: 1.1rem; }

        /* Two col layout */
        .profile-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
        @media(max-width:768px) { .profile-grid { grid-template-columns:1fr; } }

        .profile-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 2rem;
        }
        .profile-card h2 {
            font-size:1.1rem; color:var(--text-primary);
            margin-bottom:1.5rem;
            display:flex; align-items:center; gap:0.6rem;
        }
        .profile-card h2 i { color:var(--purple-neon); }

        /* History table */
        .history-row {
            display:flex; justify-content:space-between; align-items:center;
            padding: 0.8rem 0;
            border-bottom: 1px solid var(--glass-border);
            font-size:0.88rem;
        }
        .history-row:last-child { border-bottom:none; }

        /* Form tabs */
        .form-tabs { display:flex; gap:0.5rem; margin-bottom:1.5rem; }
        .form-tab { padding:0.5rem 1.2rem; border-radius:99px; border:none; cursor:pointer; font-family:'Outfit',sans-serif; font-size:0.85rem; font-weight:600; transition:all 0.2s; background:rgba(255,255,255,0.05); color:var(--text-muted); }
        .form-tab.active { background:var(--purple-primary); color:#fff; }
        .form-tab-content { display:none; }
        .form-tab-content.active { display:block; }
    </style>
</head>
<body class="dark-theme">
<?php include 'header.php'; ?>

<main class="profile-page">

    <!-- Alerts -->
    <?php if($success): ?><div class="message success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
    <?php if($error):   ?><div class="message error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

    <!-- ─── HERO ─────────────────────────────── -->
    <div class="profile-hero">
        <div class="avatar-ring">
            <div class="avatar-inner"><?= $avatarLetter ?></div>
        </div>
        <div class="profile-name"><?= htmlspecialchars($user['name'] ?: $user['username']) ?></div>
        <div style="color:var(--text-muted); font-size:0.9rem; margin-bottom:0.6rem;">@<?= htmlspecialchars($user['username']) ?></div>
        <span class="profile-role">
            <?= $user['role'] === 'admin' ? '<i class="fas fa-shield-alt"></i> Admin' : '<i class="fas fa-user"></i> Üye' ?>
        </span>
        <div class="profile-joined"><i class="fas fa-calendar-alt"></i>
            <?php
              $ca = $user['created_at'] ?? null;
              if (!empty($ca) && strtotime($ca) > 0):
            ?>
              <?= trDate($ca) ?> tarihinden beri üye
            <?php else: ?>
              Yeni üye
            <?php endif; ?>
        </div>

        <!-- Mini stats -->
        <div class="stats-grid">
            <div class="stat-mini">
                <div class="stat-mini-num" style="color:#f59e0b;"><?= (int)($user['score'] ?? 0) ?></div>
                <div class="stat-mini-label"><i class="fas fa-trophy"></i> Toplam Puan</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-num" style="color:#10b981;"><?= $testCnt ?></div>
                <div class="stat-mini-label"><i class="fas fa-tasks"></i> Test Çözüldü</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-num" style="color:#06b6d4;"><?= $bestPct ?>%</div>
                <div class="stat-mini-label"><i class="fas fa-star"></i> En İyi Skor</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-num" style="color:#ec4899;"><?= $nbCnt ?></div>
                <div class="stat-mini-label"><i class="fas fa-book"></i> Not Defteri</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-num" style="color:#a855f7;"><?= $srchCnt ?></div>
                <div class="stat-mini-label"><i class="fas fa-search"></i> Arama Yapıldı</div>
            </div>
        </div>
    </div>

    <!-- ─── ROZETLER ────────────────────────── -->
    <?php if (!empty($badges)): ?>
    <div class="profile-card" style="margin-bottom:1.5rem;">
        <h2><i class="fas fa-medal"></i> Rozetlerim</h2>
        <div class="badges-grid">
            <?php foreach($badges as $b): ?>
            <div class="badge-chip" title="<?= htmlspecialchars($b['desc']) ?>">
                <span class="badge-icon"><?= $b['icon'] ?></span>
                <span><?= htmlspecialchars($b['name']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="profile-grid">

        <!-- ─── DÜZENLEME FORMU ────────────── -->
        <div class="profile-card">
            <h2><i class="fas fa-edit"></i> Hesap Ayarları</h2>

            <!-- Tablar -->
            <div class="form-tabs">
                <button class="form-tab active" onclick="switchTab(this,'tab-profile')"><i class="fas fa-user"></i> Profil</button>
                <button class="form-tab" onclick="switchTab(this,'tab-password')"><i class="fas fa-lock"></i> Şifre</button>
            </div>

            <!-- Profil Tab -->
            <div id="tab-profile" class="form-tab-content active">
                <form method="POST" action="profile.php">
                    <div class="form-group">
                        <label>Ad Soyad</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required placeholder="Adın ve soyadın">
                    </div>
                    <div class="form-group">
                        <label>Kullanıcı Adı</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required placeholder="@kullanici_adi">
                    </div>
                    <div class="form-group">
                        <label>E-posta</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required placeholder="ornek@email.com">
                    </div>
                    <button type="submit" name="update_profile" class="btn-primary" style="width:100%;">
                        <i class="fas fa-save"></i> Güncelle
                    </button>
                </form>
            </div>

            <!-- Şifre Tab -->
            <div id="tab-password" class="form-tab-content">
                <form method="POST" action="profile.php">
                    <div class="form-group">
                        <label>Mevcut Şifre</label>
                        <input type="password" name="current_password" required placeholder="••••••••">
                    </div>
                    <div class="form-group">
                        <label>Yeni Şifre</label>
                        <input type="password" name="new_password" required placeholder="En az 6 karakter">
                    </div>
                    <div class="form-group">
                        <label>Yeni Şifre (Tekrar)</label>
                        <input type="password" name="confirm_password" required placeholder="Şifreyi tekrar gir">
                    </div>
                    <button type="submit" name="change_password" class="btn-primary btn-danger" style="width:100%; background:linear-gradient(135deg,#dc2626,#ef4444);">
                        <i class="fas fa-key"></i> Şifreyi Değiştir
                    </button>
                </form>
            </div>
        </div>

        <!-- ─── SON TESTLER ─────────────────── -->
        <div class="profile-card">
            <h2><i class="fas fa-history"></i> Son Test Sonuçları</h2>
            <?php if(empty($recentTests)): ?>
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">
                    <div style="font-size:3rem; opacity:0.3; margin-bottom:0.5rem;">📊</div>
                    Henüz test çözmedin.
                    <br><a href="test.php" class="btn-primary" style="display:inline-flex;margin-top:1rem;font-size:0.85rem;">Teste Başla</a>
                </div>
            <?php else: ?>
                <?php foreach($recentTests as $t):
                    $pct = $t['total'] > 0 ? round($t['score']/$t['total']*100) : 0;
                    $lc  = $levelColors[$t['level']] ?? '#7c3aed';
                    $ln  = $levelNames[$t['level']] ?? $t['level'];
                ?>
                <div class="history-row">
                    <div>
                        <span style="color:<?= $lc ?>; font-weight:700; font-size:0.88rem;"><?= $ln ?></span>
                        <div style="color:var(--text-muted); font-size:0.75rem; margin-top:2px;"><?= date('d.m.Y H:i', strtotime($t['completed_at'])) ?></div>
                    </div>
                    <div style="text-align:right;">
                        <span style="font-weight:700; color:<?= $pct>=70?'#34d399':($pct>=40?'#fbbf24':'#f87171') ?>; font-size:1rem;"><?= $pct ?>%</span>
                        <div style="color:var(--text-muted); font-size:0.75rem;"><?= $t['score'] ?>/<?= $t['total'] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <a href="test.php" class="btn-secondary" style="display:flex; justify-content:center; margin-top:1.2rem; font-size:0.85rem;">
                    <i class="fas fa-plus"></i> Yeni Test
                </a>
            <?php endif; ?>

            <!-- Hızlı linkler -->
            <div style="margin-top:2rem; padding-top:1.5rem; border-top:1px solid var(--glass-border);">
                <div style="font-size:0.82rem; color:var(--text-muted); margin-bottom:1rem; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Hızlı Erişim</div>
                <div style="display:flex; flex-direction:column; gap:0.5rem;">
                    <a href="notebook.php" style="display:flex; align-items:center; gap:0.6rem; color:var(--text-secondary); text-decoration:none; font-size:0.88rem; padding:0.5rem; border-radius:8px; transition:all 0.2s;" onmouseover="this.style.background='rgba(124,58,237,0.1)'" onmouseout="this.style.background='transparent'">
                        <i class="fas fa-book" style="color:var(--pink-accent);"></i> Not Defterim (<?= $nbCnt ?> kayıt)
                    </a>
                    <a href="game.php" style="display:flex; align-items:center; gap:0.6rem; color:var(--text-secondary); text-decoration:none; font-size:0.88rem; padding:0.5rem; border-radius:8px; transition:all 0.2s;" onmouseover="this.style.background='rgba(124,58,237,0.1)'" onmouseout="this.style.background='transparent'">
                        <i class="fas fa-gamepad" style="color:var(--gold-accent);"></i> Oyun Oyna
                    </a>
                    <a href="leaderboard.php" style="display:flex; align-items:center; gap:0.6rem; color:var(--text-secondary); text-decoration:none; font-size:0.88rem; padding:0.5rem; border-radius:8px; transition:all 0.2s;" onmouseover="this.style.background='rgba(124,58,237,0.1)'" onmouseout="this.style.background='transparent'">
                        <i class="fas fa-crown" style="color:#f59e0b;"></i> Liderlik Tablosu
                    </a>
                    <a href="memory.php" style="display:flex; align-items:center; gap:0.6rem; color:var(--text-secondary); text-decoration:none; font-size:0.88rem; padding:0.5rem; border-radius:8px; transition:all 0.2s;" onmouseover="this.style.background='rgba(124,58,237,0.1)'" onmouseout="this.style.background='transparent'">
                        <i class="fas fa-th" style="color:var(--cyan-accent);"></i> Hafıza Oyunu
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function switchTab(btn, tabId) {
    document.querySelectorAll('.form-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.form-tab-content').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(tabId).classList.add('active');
}
</script>

<?php include 'footer.php'; ?>
</body>
</html>