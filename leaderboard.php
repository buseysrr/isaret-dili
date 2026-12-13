<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Liderlik tablosu verileri
$stmt = $conn->prepare("
    SELECT u.username, u.name, u.score, u.role,
           COUNT(DISTINCT tr.id) as test_count,
           MAX(ROUND(tr.score/tr.total*100)) as best_pct
    FROM users u
    LEFT JOIN test_results tr ON u.id = tr.user_id AND tr.total > 0
    GROUP BY u.id
    ORDER BY u.score DESC
    LIMIT 20
");
$stmt->execute();
$leaders = $stmt->fetchAll();

// Kendi sıram
$myRank = null;
foreach($leaders as $i => $l) {
    if ($l['username'] === ($_SESSION['username'] ?? '')) {
        $myRank = $i + 1; break;
    }
}

$avatarColors = ['#7c3aed','#0891b2','#059669','#d97706','#dc2626','#a855f7'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liderlik Tablosu — İşaret Dili</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .leaderboard-container { max-width: 800px; margin: 2.5rem auto; padding: 0 1.5rem; position:relative; z-index:1; }

        /* ── Başlık Glow ── */
        .lb-header-glow {
            text-align: center; margin-bottom: 2.5rem; padding: 2.5rem;
            background: linear-gradient(135deg, rgba(245,158,11,0.10) 0%, rgba(124,58,237,0.08) 50%, rgba(6,182,212,0.06) 100%);
            border: 1px solid rgba(245,158,11,0.25); border-radius: 24px;
            position: relative; overflow: hidden;
        }
        .lb-header-glow::before { content:''; position:absolute; inset:0; background:radial-gradient(ellipse 70% 50% at 50% 0%,rgba(245,158,11,0.18),transparent 70%); pointer-events:none; }
        .lb-crown { font-size:3.5rem; display:block; margin-bottom:0.5rem; filter:drop-shadow(0 0 20px rgba(245,158,11,0.7)); animation:crownPulse 2.5s ease-in-out infinite; }
        @keyframes crownPulse { 0%,100%{transform:scale(1) rotate(-4deg);} 50%{transform:scale(1.1) rotate(4deg);} }

        /* ── Podyum ── */
        .lb-podium { display:flex; align-items:flex-end; justify-content:center; gap:1.2rem; margin:0 0 2.5rem; }
        .lb-podium-item { display:flex; flex-direction:column; align-items:center; gap:0.7rem; flex:1; max-width:220px; }

        .lb-avatar-ring { padding:3px; border-radius:50%; animation:ringRotate 5s linear infinite; }
        .rank-1 .lb-avatar-ring { background:conic-gradient(#f59e0b,#fde68a,#f59e0b,#b45309,#f59e0b); box-shadow:0 0 28px rgba(245,158,11,0.7); }
        .rank-2 .lb-avatar-ring { background:conic-gradient(#94a3b8,#e2e8f0,#94a3b8,#475569,#94a3b8); box-shadow:0 0 18px rgba(148,163,184,0.5); }
        .rank-3 .lb-avatar-ring { background:conic-gradient(#b45309,#d97706,#b45309,#78350f,#b45309); box-shadow:0 0 18px rgba(180,83,9,0.5); }
        @keyframes ringRotate { to { transform:rotate(360deg); } }

        .lb-avatar { border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:900; color:#fff; font-family:'Outfit',sans-serif; animation:ringRotate 5s linear infinite reverse; }
        .rank-1 .lb-avatar { width:76px; height:76px; font-size:2.2rem; }
        .rank-2 .lb-avatar { width:62px; height:62px; font-size:1.7rem; }
        .rank-3 .lb-avatar { width:56px; height:56px; font-size:1.4rem; }

        .lb-name { font-size:0.9rem; font-weight:800; text-align:center; max-width:120px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .rank-1 .lb-name { color:#fbbf24; font-size:1rem; text-shadow:0 0 12px rgba(245,158,11,0.5); }
        .rank-2 .lb-name { color:#e2e8f0; }
        .rank-3 .lb-name { color:#fcd34d; }

        .lb-score-pill { font-size:0.75rem; font-weight:700; padding:0.2rem 0.8rem; border-radius:99px; }
        .rank-1 .lb-score-pill { background:rgba(245,158,11,0.2); color:#fbbf24; border:1px solid rgba(245,158,11,0.4); }
        .rank-2 .lb-score-pill { background:rgba(148,163,184,0.15); color:#cbd5e1; border:1px solid rgba(148,163,184,0.3); }
        .rank-3 .lb-score-pill { background:rgba(180,83,9,0.2); color:#fcd34d; border:1px solid rgba(180,83,9,0.4); }

        .podium-block { width:100%; border-radius:16px 16px 0 0; display:flex; align-items:center; justify-content:center; font-size:2.4rem; position:relative; overflow:hidden; }
        .podium-block::after { content:''; position:absolute; top:0; left:-60%; width:40%; height:100%; background:linear-gradient(90deg,transparent,rgba(255,255,255,0.18),transparent); animation:shimmerBlock 3s ease infinite; }
        @keyframes shimmerBlock { 0%{left:-60%;} 100%{left:150%;} }
        .rank-1 .podium-block { background:linear-gradient(180deg,#fbbf24,#d97706,#92400e); height:105px; box-shadow:0 -6px 24px rgba(245,158,11,0.5); }
        .rank-2 .podium-block { background:linear-gradient(180deg,#94a3b8,#475569,#1e293b); height:75px; box-shadow:0 -4px 16px rgba(148,163,184,0.25); }
        .rank-3 .podium-block { background:linear-gradient(180deg,#d97706,#b45309,#451a03); height:58px; box-shadow:0 -4px 14px rgba(180,83,9,0.35); }

        /* ── Liste ── */
        .lb-list { display:flex; flex-direction:column; gap:0.6rem; }
        .lb-row {
            display:flex; align-items:center; gap:1rem;
            padding:1rem 1.4rem;
            background:rgba(255,255,255,0.03);
            border:1.5px solid rgba(255,255,255,0.07);
            border-radius:16px;
            transition:all 0.25s;
            position:relative; overflow:hidden;
        }
        .lb-row:hover { border-color:rgba(167,139,250,0.4); background:rgba(124,58,237,0.09); transform:translateX(5px); box-shadow:0 4px 20px rgba(0,0,0,0.35); }
        .lb-row.is-me { border-color:rgba(124,58,237,0.55); background:rgba(124,58,237,0.11); box-shadow:0 0 0 1px rgba(124,58,237,0.2),0 4px 20px rgba(124,58,237,0.15); }

        .lb-rank-num { font-size:1rem; font-weight:900; min-width:2.2rem; text-align:center; }
        .lb-rank-num.gold   { color:#f59e0b; text-shadow:0 0 12px rgba(245,158,11,0.6); font-size:1.5rem; }
        .lb-rank-num.silver { color:#94a3b8; text-shadow:0 0 10px rgba(148,163,184,0.5); font-size:1.4rem; }
        .lb-rank-num.bronze { color:#d97706; text-shadow:0 0 10px rgba(180,83,9,0.5); font-size:1.3rem; }
        .lb-rank-num.other  { color:var(--text-muted); }

        .lb-mini-avatar { width:44px; height:44px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.1rem; font-weight:800; color:#fff; flex-shrink:0; box-shadow:0 3px 12px rgba(0,0,0,0.35); }
        .lb-info { flex:1; min-width:0; }
        .lb-info-name { font-weight:700; font-size:0.95rem; color:var(--text-primary); }
        .lb-info-sub  { font-size:0.75rem; color:var(--text-muted); margin-top:2px; }
        .lb-points { font-size:1.05rem; font-weight:800; color:#fbbf24; text-shadow:0 0 10px rgba(245,158,11,0.35); white-space:nowrap; }
    </style>
</head>
<body class="dark-theme">
<?php include 'header.php'; ?>

<main class="leaderboard-container">
    <div class="lb-header-glow">
        <span class="lb-crown">👑</span>
        <h1 style="font-size:2.4rem; margin-bottom:0.4rem;">Liderlik Tablosu</h1>
        <p style="color:var(--text-muted);">En çok puan toplayan efsanevi oyuncular</p>
        <?php if($myRank): ?>
        <div style="display:inline-block; margin-top:1rem; padding:0.5rem 1.6rem; background:rgba(124,58,237,0.2); border:1px solid rgba(124,58,237,0.4); border-radius:99px; font-size:0.9rem; color:var(--purple-neon); font-weight:700;">
            <i class="fas fa-user"></i> Senin Sıran: <strong>#<?= $myRank ?></strong>
        </div>
        <?php endif; ?>
    </div>

    <!-- Podyum (ilk 3) -->
    <?php if (count($leaders) >= 3):
        $podiumOrder = [1, 0, 2]; // 2. 1. 3. sıralaması
    ?>
    <div class="lb-podium">
        <?php foreach($podiumOrder as $idx):
            $l = $leaders[$idx] ?? null;
            if (!$l) continue;
            $rank = $idx + 1;
            $ac   = $avatarColors[crc32($l['username']) % count($avatarColors)];
            $al   = strtoupper(mb_substr($l['name'] ?: $l['username'], 0, 1));
        ?>
        <div class="lb-podium-item rank-<?= $rank ?>">
            <div class="lb-avatar-ring">
                <div class="lb-avatar" style="background:<?= $ac ?>;"><?= $al ?></div>
            </div>
            <div class="lb-name"><?= htmlspecialchars($l['username']) ?></div>
            <div class="lb-score-pill"><?= number_format((int)$l['score']) ?> puan</div>
            <div class="podium-block">
                <?= $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : '🥉') ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Liste (tümü) -->
    <div class="lb-list">
        <?php foreach($leaders as $i => $l):
            $rank   = $i + 1;
            $ac     = $avatarColors[crc32($l['username']) % count($avatarColors)];
            $al     = strtoupper(mb_substr($l['name'] ?: $l['username'], 0, 1));
            $isMe   = ($l['username'] === ($_SESSION['username'] ?? ''));
            $rnkClass = $rank===1?'gold':($rank===2?'silver':($rank===3?'bronze':''));
        ?>
        <div class="lb-row <?= $isMe?'is-me':'' ?>">
            <div class="lb-rank-num <?= $rank<=3?$rnkClass:'other' ?>">
                <?= $rank <= 3 ? ['🥇','🥈','🥉'][$rank-1] : "#$rank" ?>
            </div>
            <div class="lb-mini-avatar" style="background:<?= $ac ?>;"><?= $al ?></div>
            <div class="lb-info">
                <div class="lb-info-name">
                    <?= htmlspecialchars($l['username']) ?>
                    <?php if($isMe): ?><span style="color:var(--purple-neon);font-size:0.75rem;"> (sen)</span><?php endif; ?>
                    <?php if($l['role']==='admin'): ?><span style="color:#f59e0b;font-size:0.75rem;"> 🛡️</span><?php endif; ?>
                </div>
                <div class="lb-info-sub">
                    <?= (int)$l['test_count'] ?> test · En iyi: <?= (int)$l['best_pct'] ?>%
                </div>
            </div>
            <div class="lb-points"><?= number_format((int)$l['score']) ?> <span style="font-size:0.65rem;color:var(--text-muted);font-weight:400;">puan</span></div>
        </div>
        <?php endforeach; ?>

        <?php if(empty($leaders)): ?>
        <div style="text-align:center; padding:3rem; color:var(--text-muted);">
            <div style="font-size:3rem; margin-bottom:1rem; opacity:0.3;">🏆</div>
            Henüz kimse puan kazanmamış. İlk sen ol!
        </div>
        <?php endif; ?>
    </div>

    <div style="text-align:center; margin-top:2rem;">
        <a href="test.php" class="btn-primary"><i class="fas fa-tasks"></i> Puan Kazan</a>
        <a href="game.php" class="btn-secondary" style="margin-left:0.8rem;"><i class="fas fa-gamepad"></i> Oyun Oyna</a>
    </div>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
