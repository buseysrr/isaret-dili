<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$words = [
    'merhaba', 'günaydın', 'nasılsın', 'iyiyim', 'teşekkürler',
    'sevgi', 'aşk', 'arkadaş', 'okul', 'ev',
    'anne', 'baba', 'kardeş', 'su', 'yemek',
    'güzel', 'çirkin', 'mutlu', 'üzgün', 'kızgın',
    'evet', 'hayır', 'tamam', 'lütfen', 'yardım',
    'büyük', 'küçük', 'hızlı', 'yavaş', 'soğuk',
];

$message = '';
$messageType = '';
$gameOver = false;

if (isset($_POST['action']) && $_POST['action'] == 'restart') {
    unset($_SESSION['game_word']);
    $_SESSION['used_words'] = [];
    $_SESSION['hint_used'] = false;
    $stmt = $conn->prepare("UPDATE users SET score = 0 WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

function pickNewWord($words) {
    if (!isset($_SESSION['used_words'])) $_SESSION['used_words'] = [];
    $available = array_diff($words, $_SESSION['used_words']);
    if (empty($available)) return null;
    $newWord = $available[array_rand($available)];
    $_SESSION['game_word']   = $newWord;
    $_SESSION['used_words'][] = $newWord;
    $_SESSION['hint_used']   = false;
    return $newWord;
}

if (!isset($_SESSION['game_word'])) {
    $word = pickNewWord($words);
    if ($word === null) $gameOver = true;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['guess']) && !$gameOver) {
        $userGuess   = strtolower(trim($_POST['guess']));
        $correctWord = $_SESSION['game_word'];
        if ($userGuess == $correctWord) {
            $message = '🎉 Tebrikler! Doğru bildiniz! +10 puan!';
            $messageType = 'success';
            $stmt = $conn->prepare("UPDATE users SET score = score + 10 WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $word = pickNewWord($words);
            if ($word === null) { $gameOver = true; $message = '🏆 Tüm kelimeleri bildiniz! Muhteşem!'; }
        } else {
            $message = '❌ Yanlış cevap! Tekrar deneyin.';
            $messageType = 'error';
        }
    }
    if (isset($_POST['action']) && $_POST['action'] == 'new_word' && !$gameOver) {
        $word = pickNewWord($words);
        if ($word === null) { $gameOver = true; $message = '🏁 Oyun Bitti! Sorulacak kelime kalmadı.'; $messageType = 'info'; }
    }
    if (isset($_POST['action']) && $_POST['action'] == 'hint' && !$gameOver) {
        if (!$_SESSION['hint_used']) {
            $_SESSION['hint_used'] = true;
            $stmt = $conn->prepare("UPDATE users SET score = score - 5 WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $message = "💡 İpucu (-5 Puan): İlk harf \"" . mb_substr($_SESSION['game_word'], 0, 1, 'UTF-8') . "\" ve " . mb_strlen($_SESSION['game_word'], 'UTF-8') . " harf uzunluğunda.";
        } else {
            $message = "💡 İpucu: İlk harf \"" . mb_substr($_SESSION['game_word'], 0, 1, 'UTF-8') . "\"";
        }
        $messageType = 'info';
    }
}

$stmt = $conn->prepare("SELECT score FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$userScore = $stmt->fetchColumn();

$totalWords   = count($words);
$usedWords    = count($_SESSION['used_words'] ?? []);
$progressPct  = $totalWords > 0 ? round($usedWords / $totalWords * 100) : 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İşaret Dili Oyunu — Tahmin Et!</title>
    <meta name="description" content="İşaret dilindeki hareketi gör ve kelimeyi tahmin et!">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="dark-theme">
    <?php include 'header.php'; ?>

    <main class="main-container" style="max-width:820px;">
        <div class="game-container">

            <!-- Score + Progress -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
                <div class="score-board">
                    <i class="fas fa-trophy"></i>
                    <span><?= $userScore ?> Puan</span>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:0.82rem; color:var(--text-muted); margin-bottom:0.4rem;"><?= $usedWords ?>/<?= $totalWords ?> kelime</div>
                    <div style="width:160px; height:6px; background:rgba(255,255,255,0.08); border-radius:99px; overflow:hidden;">
                        <div style="width:<?= $progressPct ?>%; height:100%; background:linear-gradient(90deg,var(--purple-primary),var(--cyan-accent)); border-radius:99px; transition:width 0.5s;"></div>
                    </div>
                </div>
            </div>

            <?php if ($gameOver): ?>
            <!-- GAME OVER -->
            <div style="text-align:center; padding:2rem 0;">
                <div style="font-size:5rem; margin-bottom:1rem;">🏆</div>
                <h1>Oyun Bitti!</h1>
                <p style="color:var(--text-muted); margin:1rem 0;">Tüm <?= $totalWords ?> kelimeyi tamamladınız!</p>
                <div style="font-size:2.5rem; font-weight:800; color:var(--gold-accent); margin:1.5rem 0;"><?= $userScore ?> Puan</div>
                <form method="POST">
                    <input type="hidden" name="action" value="restart">
                    <button type="submit" class="btn-primary btn-success" style="border-radius:99px;">
                        <i class="fas fa-redo"></i> Tekrar Oyna
                    </button>
                </form>
                <a href="test.php" class="btn-secondary" style="display:inline-flex; margin-top:1rem;">
                    <i class="fas fa-tasks"></i> Teste Geç
                </a>
            </div>

            <?php else: ?>
            <!-- GAME PLAY -->
            <h1 style="font-size:1.8rem; margin-bottom:0.3rem;">Bu İşaret Ne Anlama Geliyor?</h1>
            <p style="text-align:center; color:var(--text-muted); margin-bottom:1.5rem; font-size:0.88rem;">
                <i class="fas fa-eye"></i> İşareti izle ve kelimeyi tahmin et!
            </p>

            <!-- GIF Area -->
            <div style="display:flex; justify-content:center; margin-bottom:2rem;">
                <div id="loading" style="display:flex; flex-direction:column; align-items:center; gap:1rem; padding:3rem; color:var(--text-muted);">
                    <div class="loading-sign">Video yükleniyor</div>
                </div>
                <img id="questionGif" class="game-gif" style="display:none;" alt="İşaret">
            </div>

            <?php if($message): ?>
            <div class="message <?= $messageType ?>" style="margin-bottom:1.5rem;">
                <?= $message ?>
            </div>
            <?php endif; ?>

            <!-- Answer Form -->
            <form method="POST" class="game-form" id="guessForm">
                <input type="text" name="guess" id="guessInput" placeholder="Cevabınızı yazın..." required autocomplete="off" autofocus>
                <button type="submit" class="game-btn">
                    <i class="fas fa-check"></i> Tahmin Et
                </button>
            </form>

            <!-- Actions -->
            <div class="game-actions">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="hint">
                    <button type="submit" class="game-btn btn-hint" <?= $_SESSION['hint_used'] ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                        <i class="fas fa-lightbulb"></i> İpucu <?= $_SESSION['hint_used'] ? '(Kullanıldı)' : '(-5 Puan)' ?>
                    </button>
                </form>

                <form method="POST" style="display:inline;" id="skipForm">
                    <input type="hidden" name="action" value="new_word">
                    <button type="submit" class="game-btn btn-skip">
                        <i class="fas fa-forward"></i> Pas Geç
                    </button>
                </form>

                <form method="POST" style="display:inline;" onsubmit="return confirm('Skoru sıfırlamak istiyor musunuz?')">
                    <input type="hidden" name="action" value="restart">
                    <button type="submit" class="game-btn btn-danger">
                        <i class="fas fa-trash"></i> Sıfırla
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <?php if (!$gameOver): ?>
    <script>
    $(document).ready(function() {
        const word = '<?php echo addslashes($_SESSION['game_word']); ?>';
        const ts   = new Date().getTime();

        $.ajax({
            url: 'get_sign.php',
            data: { word: word, _: ts },
            dataType: 'json',
            success: function(response) {
                $('#loading').hide();
                if (response.url) {
                    $('#questionGif').attr('src', response.url).show();
                } else {
                    // Harf harf göster
                    showLetters(word);
                }
            },
            error: function() {
                showLetters(word);
            }
        });

        function showLetters(word) {
            const valid = 'abcçdefgğhıijklmnoöprsştuüvyzqwx';
            let html = '<div style="display:flex;flex-wrap:wrap;gap:0.7rem;justify-content:center;padding:1rem;">';
            for (const ch of word) {
                if (valid.includes(ch)) {
                    html += `<img src="images/${ch}.png" class="letter-sign" alt="${ch}" title="${ch}">`;
                }
            }
            html += '</div>';
            $('#loading').html(html).show();
        }
    });
    </script>
    <?php endif; ?>

    <?php include 'footer.php'; ?>
</body>
</html>
