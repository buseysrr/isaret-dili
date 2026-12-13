<?php
session_start();
require_once 'config.php';

/* ══════════════════════════════════════════════
   TEST.PHP — 3 Seviyeli İşaret Dili Testi
   Başlangıç / Orta / İleri
   ══════════════════════════════════════════════ */

// ─── SORU BANKALARI ─────────────────────────────
// Başlangıç: tek kelime GIF + 4 şık
// Orta: tek kelime GIF + 4 şık (daha zor kelimeler)
// İleri: 2 GIF arka arkaya + 4 şık (cümle tahmini)

$questionBank = [
    'baslangic' => [
        ['word'=>'merhaba',     'options'=>['merhaba','günaydın','hoşçakal','nasılsın']],
        ['word'=>'günaydın',    'options'=>['iyi akşamlar','merhaba','günaydın','hoşçakal']],
        ['word'=>'teşekkürler', 'options'=>['özür dilerim','teşekkürler','rica ederim','merhaba']],
        ['word'=>'anne',        'options'=>['baba','anne','kardeş','abla']],
        ['word'=>'baba',        'options'=>['anne','kardeş','baba','dede']],
        ['word'=>'su',          'options'=>['yemek','su','ekmek','çay']],
        ['word'=>'yemek',       'options'=>['içmek','yemek','su','ekmek']],
        ['word'=>'ev',          'options'=>['okul','ev','iş','park']],
        ['word'=>'okul',        'options'=>['ev','hastane','okul','market']],
        ['word'=>'arkadaş',     'options'=>['düşman','arkadaş','komşu','tanıdık']],
        ['word'=>'sevgi',       'options'=>['nefret','sevgi','öfke','korku']],
        ['word'=>'mutlu',       'options'=>['üzgün','kızgın','mutlu','şaşkın']],
        ['word'=>'üzgün',       'options'=>['mutlu','üzgün','kızgın','yorgun']],
        ['word'=>'güzel',       'options'=>['çirkin','güzel','kötü','sıradan']],
        ['word'=>'evet',        'options'=>['hayır','belki','evet','bilmiyorum']],
        ['word'=>'hayır',       'options'=>['evet','hayır','belki','tamam']],
        ['word'=>'tamam',       'options'=>['hayır','evet','tamam','olmaz']],
        ['word'=>'lütfen',      'options'=>['teşekkürler','lütfen','tamam','özür']],
        ['word'=>'yardım',      'options'=>['engel','yardım','sorun','problem']],
        ['word'=>'isim',        'options'=>['isim','yaş','şehir','meslek']],
    ],
    'orta' => [
        ['word'=>'hastane',     'options'=>['okul','hastane','eczane','klinik']],
        ['word'=>'market',      'options'=>['restoran','market','dükkan','mağaza']],
        ['word'=>'çalışmak',    'options'=>['dinlenmek','çalışmak','uyumak','oynamak']],
        ['word'=>'öğretmen',    'options'=>['doktor','avukat','öğretmen','mühendis']],
        ['word'=>'doktor',      'options'=>['öğretmen','doktor','hemşire','eczacı']],
        ['word'=>'para',        'options'=>['para','zaman','iş','ev']],
        ['word'=>'telefon',     'options'=>['bilgisayar','tablet','telefon','televizyon']],
        ['word'=>'araba',       'options'=>['otobüs','araba','bisiklet','uçak']],
        ['word'=>'kahve',       'options'=>['çay','su','kahve','süt']],
        ['word'=>'sabah',       'options'=>['akşam','öğle','sabah','gece']],
        ['word'=>'akşam',       'options'=>['sabah','öğle','akşam','gece']],
        ['word'=>'hafta',       'options'=>['ay','gün','yıl','hafta']],
        ['word'=>'şehir',       'options'=>['köy','kasaba','şehir','mahalle']],
        ['word'=>'renk',        'options'=>['renk','sayı','harf','şekil']],
        ['word'=>'kırmızı',     'options'=>['mavi','yeşil','kırmızı','sarı']],
        ['word'=>'mavi',        'options'=>['kırmızı','mavi','yeşil','sarı']],
        ['word'=>'büyük',       'options'=>['küçük','büyük','orta','geniş']],
        ['word'=>'küçük',       'options'=>['büyük','küçük','dar','sığ']],
        ['word'=>'hızlı',       'options'=>['yavaş','hızlı','durgun','ağır']],
        ['word'=>'soğuk',       'options'=>['sıcak','soğuk','ılık','serinlemek']],
    ],
    'ileri' => [
        // 2 kelimelik ifadeler — 2 GIF arka arkaya gösterilecek
        ['word'=>'merhaba nasılsın',    'options'=>['merhaba nasılsın','günaydın nasılsın','hoşçakal görüşürüz','merhaba hoşçakal'],        'hint'=>'Selamlama cümlesi'],
        ['word'=>'teşekkürler iyiyim',  'options'=>['teşekkürler iyiyim','özür dilerim kötüyüm','merhaba iyiyim','lütfen yardım'],           'hint'=>'Teşekkür + durum'],
        ['word'=>'okul nerede',         'options'=>['ev nerede','hastane nerede','okul nerede','market nerede'],                             'hint'=>'Yer sorma'],
        ['word'=>'isim ne',             'options'=>['yaş kaç','isim ne','nerede oturuyorsun','meslek ne'],                                   'hint'=>'Tanışma sorusu'],
        ['word'=>'su lütfen',           'options'=>['yemek lütfen','su lütfen','kahve lütfen','ekmek lütfen'],                               'hint'=>'Rica cümlesi'],
        ['word'=>'anne baba',           'options'=>['anne baba','kardeş arkadaş','dede nine','abla ağabey'],                                 'hint'=>'Aile bireyleri'],
        ['word'=>'yardım lütfen',       'options'=>['yardım lütfen','tamam teşekkürler','hayır olmaz','evet lütfen'],                        'hint'=>'Yardım isteme'],
        ['word'=>'mutlu üzgün',         'options'=>['mutlu üzgün','güzel çirkin','büyük küçük','hızlı yavaş'],                               'hint'=>'Duygu zıtlığı'],
        ['word'=>'günaydın teşekkürler','options'=>['günaydın teşekkürler','iyi akşamlar lütfen','hoşçakal özür','merhaba yardım'],           'hint'=>'Sabah selamı'],
        ['word'=>'tamam evet',          'options'=>['hayır olmaz','belki sonra','tamam evet','lütfen hayır'],                                 'hint'=>'Onay ifadesi'],
        ['word'=>'ev okul',             'options'=>['ev okul','hastane market','park bahçe','iş şehir'],                                     'hint'=>'Mekan isimleri'],
        ['word'=>'hayır teşekkürler',   'options'=>['evet lütfen','hayır teşekkürler','tamam olur','belki evet'],                             'hint'=>'Nezaket reddi'],
        ['word'=>'güzel mutlu',         'options'=>['çirkin üzgün','güzel mutlu','kötü kızgın','büyük hızlı'],                               'hint'=>'Olumlu sıfatlar'],
        ['word'=>'arkadaş sevgi',       'options'=>['düşman nefret','arkadaş sevgi','komşu korku','tanıdık öfke'],                           'hint'=>'Dostluk ifadesi'],
        ['word'=>'hastane yardım',      'options'=>['okul ders','hastane yardım','market para','ev yemek'],                                  'hint'=>'Acil durum'],
        ['word'=>'büyük ev',            'options'=>['küçük okul','büyük ev','hızlı araba','soğuk su'],                                       'hint'=>'Betimleme'],
        ['word'=>'sabah kahve',         'options'=>['akşam çay','sabah kahve','öğle yemek','gece su'],                                       'hint'=>'Günlük rutin'],
        ['word'=>'anne sevgi',          'options'=>['baba öfke','anne sevgi','kardeş korku','arkadaş nefret'],                                'hint'=>'Aile sevgisi'],
        ['word'=>'lütfen su',           'options'=>['lütfen su','tamam yemek','hayır kahve','evet ekmek'],                                   'hint'=>'Kibarca istek'],
        ['word'=>'okul arkadaş',        'options'=>['hastane doktor','okul arkadaş','ev anne','market para'],                                'hint'=>'Okul hayatı'],
    ],
];

// ─── OTURUM KONTROL ──────────────────────────────
$isLoggedIn = isset($_SESSION['user_id']);

// ─── SAYFA MODE ──────────────────────────────────
$level      = isset($_GET['level']) && array_key_exists($_GET['level'], $questionBank) ? $_GET['level'] : null;
$mode       = 'select';

// ─── TEST SESSION INIT ────────────────────────
if ($level && !isset($_POST['test_action'])) {
    if (!isset($_SESSION['test_level']) || $_SESSION['test_level'] !== $level || isset($_GET['restart'])) {
        $qs = $questionBank[$level];
        shuffle($qs);
        $_SESSION['test_questions']  = $qs;
        $_SESSION['test_level']      = $level;
        $_SESSION['test_current']    = 0;
        $_SESSION['test_score']      = 0;
        $_SESSION['test_wrong']      = [];
    }
    $mode = 'quiz';
} elseif (isset($_POST['test_action']) && isset($_POST['level'])) {
    $level = $_POST['level'];
    $mode  = 'quiz';
}

// ─── Türkçe normalize yardımcısı ────────────────
function normalizeTR($str) {
    $str = mb_strtolower(trim($str), 'UTF-8');
    $str = preg_replace('/\s+/', ' ', $str);
    return $str;
}

// ─── POST: CEVAP İŞLE ────────────────────────────
$feedback = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_action'])) {
    $action = $_POST['test_action'];

    if ($action === 'answer' && isset($_SESSION['test_questions']) && isset($_SESSION['test_current'])) {
        $current   = (int)$_SESSION['test_current'];
        $questions = $_SESSION['test_questions'];

        if (!isset($questions[$current])) {
            $mode = 'result';
        } else {
        $q         = $questions[$current];
        $correct   = normalizeTR($q['word']);
        $userAnswer = normalizeTR($_POST['answer'] ?? '');
        $isCorrect  = ($userAnswer === $correct);

        if ($isCorrect) {
            $_SESSION['test_score']++;
            $feedback = ['type'=>'correct', 'msg'=>'✅ Doğru! Harika!'];
        } else {
            $feedback = ['type'=>'wrong', 'msg'=>'❌ Yanlış! Doğru: <strong>' . htmlspecialchars($q['word']) . '</strong>'];
            $_SESSION['test_wrong'][] = $q['word'];

            // Not defterine ekle
            if ($isLoggedIn) {
                $stmt = $conn->prepare("
                    INSERT INTO notebook (user_id, question_word, level)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE wrong_count = wrong_count + 1, last_wrong = NOW()
                ");
                $stmt->execute([$_SESSION['user_id'], $q['word'], $level]);
            }
        }

        $_SESSION['test_current']++;

        // Test bitti mi?
        if ($_SESSION['test_current'] >= count($questions)) {
            if ($isLoggedIn) {
                $stmt = $conn->prepare("INSERT INTO test_results (user_id, level, score, total) VALUES (?,?,?,?)");
                $stmt->execute([$_SESSION['user_id'], $level, $_SESSION['test_score'], count($questions)]);
                $stmt2 = $conn->prepare("UPDATE users SET score = score + ? WHERE id = ?");
                $stmt2->execute([$_SESSION['test_score'] * 5, $_SESSION['user_id']]);
            }
            $mode = 'result';
        } else {
            $mode = 'quiz';
        }
        }
    }
}

// ─── MEVCUT SORU ─────────────────────────────────
$currentQ  = null;
$totalQ    = 0;
$currentNo = 0;
if ($mode === 'quiz' && isset($_SESSION['test_questions'])) {
    $currentNo = $_SESSION['test_current'];
    $totalQ    = count($_SESSION['test_questions']);
    if ($currentNo < $totalQ) {
        $currentQ = $_SESSION['test_questions'][$currentNo];
    } else {
        $mode = 'result';
    }
}

$levelNames = ['baslangic'=>'Başlangıç','orta'=>'Orta','ileri'=>'İleri'];
$levelColors = ['baslangic'=>'#10b981','orta'=>'#f59e0b','ileri'=>'#ef4444'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İşaret Dili Testi — <?= $mode === 'select' ? 'Seviye Seç' : ($levelNames[$level] ?? '') . ' Seviyesi' ?></title>
    <meta name="description" content="Türk İşaret Dili bilginizi 3 farklı seviyede test edin.">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    /* ── İleri Seviye: Çift GIF Container ── */
    .dual-gif-container {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .dual-gif-container .test-gif {
        height: 180px;
        max-width: 200px;
    }
    .gif-separator {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.3rem;
        color: var(--text-muted);
        font-size: 1.2rem;
        padding: 0 0.3rem;
    }
    .gif-separator i {
        animation: arrowPulse 1.5s ease-in-out infinite;
    }
    @keyframes arrowPulse {
        0%,100% { transform: translateX(0); opacity: 0.5; }
        50%     { transform: translateX(4px); opacity: 1; }
    }

    /* ── GIF Sıra Numarası ── */
    .gif-number {
        position: absolute;
        top: 8px; left: 8px;
        background: rgba(124,58,237,0.85);
        color: #fff;
        width: 28px; height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 800;
        z-index: 2;
        box-shadow: 0 2px 8px rgba(0,0,0,0.4);
    }
    .gif-wrapper {
        position: relative;
        display: inline-block;
    }

    /* ── Level kartlarına ikon glow ── */
    .level-card .level-icon {
        transition: transform 0.3s, filter 0.3s;
    }
    .level-card:hover .level-icon {
        transform: scale(1.15);
        filter: drop-shadow(0 0 18px currentColor);
    }

    /* ── Puan animasyonu ── */
    @keyframes scorePopIn {
        0%   { transform: scale(0.5); opacity: 0; }
        60%  { transform: scale(1.2); }
        100% { transform: scale(1); opacity: 1; }
    }
    .score-pop {
        animation: scorePopIn 0.5s cubic-bezier(0.34,1.56,0.64,1);
    }

    /* ── Seçili şık ── */
    .test-option.active-choice {
        background: rgba(124,58,237,0.25);
        border-color: var(--purple-bright);
        color: #fff;
        box-shadow: 0 0 15px rgba(124,58,237,0.3);
    }

    /* ── İpucu badge ── */
    .hint-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 1rem;
        background: rgba(245,158,11,0.12);
        border: 1px solid rgba(245,158,11,0.3);
        border-radius: 99px;
        font-size: 0.82rem;
        color: #fbbf24;
        font-weight: 600;
        margin-bottom: 1rem;
    }
    </style>
</head>
<body class="dark-theme">
<?php include 'header.php'; ?>

<main class="main-container test-container">

<?php if ($mode === 'select'): ?>
<!-- ═══════════ SEVIYE SEÇİM ═══════════ -->
<div style="text-align:center; margin-bottom:3rem;">
    <h1><i class="fas fa-tasks" style="font-size:2rem; margin-right:0.5rem;"></i>İşaret Dili Testi</h1>
    <p style="font-size:1.05rem; color:var(--text-muted); margin-top:0.5rem;">Bilgini ölç, eksiklerini not defterine kaydet!</p>
</div>

<div class="level-selector">
    <a href="test.php?level=baslangic&restart=1" class="level-card beginner">
        <span class="level-icon">🌱</span>
        <h3>Başlangıç</h3>
        <p>Temel kelimeler, selamlama ve günlük hayat ifadeleri</p>
        <div class="level-badge">20 Soru · Çoktan Seçmeli</div>
    </a>
    <a href="test.php?level=orta&restart=1" class="level-card intermediate">
        <span class="level-icon">⚡</span>
        <h3>Orta Seviye</h3>
        <p>Meslekler, renkler, zaman ve günlük konuşma</p>
        <div class="level-badge">20 Soru · Çoktan Seçmeli</div>
    </a>
    <a href="test.php?level=ileri&restart=1" class="level-card advanced">
        <span class="level-icon">🔥</span>
        <h3>İleri Seviye</h3>
        <p>2 GIF arka arkaya — cümle düzeyinde sorular</p>
        <div class="level-badge">20 Soru · Çift GIF + Çoktan Seçmeli</div>
    </a>
</div>

<?php if($isLoggedIn): ?>
<div class="test-card" style="margin-top:2rem;">
    <h2 style="font-size:1.2rem;"><i class="fas fa-history" style="color:var(--purple-neon); margin-right:0.5rem;"></i>Son Test Sonuçlarım</h2>
    <?php
        $history = $conn->prepare("SELECT level, score, total, completed_at FROM test_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 5");
        $history->execute([$_SESSION['user_id']]);
        $results = $history->fetchAll();
        if($results):
    ?>
    <div style="display:flex; flex-direction:column; gap:0.8rem; margin-top:1rem;">
    <?php foreach($results as $r): 
        $pct = $r['total']>0 ? round($r['score']/$r['total']*100) : 0;
        $ln  = $levelNames[$r['level']] ?? $r['level'];
        $lc  = $levelColors[$r['level']] ?? '#7c3aed';
    ?>
        <div style="display:flex; justify-content:space-between; align-items:center; padding:0.9rem 1.2rem; background:var(--glass-bg); border-radius:12px; border:1px solid var(--glass-border);">
            <span style="color:var(--text-secondary); font-size:0.9rem;"><i class="fas fa-calendar-alt" style="margin-right:0.4rem;"></i><?= date('d.m.Y H:i', strtotime($r['completed_at'])) ?></span>
            <span style="color:<?= $lc ?>; font-weight:700;"><?= $ln ?></span>
            <span style="font-weight:700; color:<?= $pct>=70?'#34d399':($pct>=40?'#fbbf24':'#f87171') ?>"><?= $r['score'] ?>/<?= $r['total'] ?> (<?= $pct ?>%)</span>
        </div>
    <?php endforeach; ?>
    </div>
    <?php else: ?>
        <p style="color:var(--text-muted); margin-top:0.5rem;">Henüz test çözmediniz. Hadi başlayalım!</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php elseif ($mode === 'quiz' && $currentQ): ?>
<!-- ═══════════ QUIZ EKRANI ═══════════ -->
<div class="test-card">
    <!-- Header -->
    <div class="test-meta">
        <span>
            <span style="color:<?= $levelColors[$level] ?>; font-weight:700;">
                <?= $levelNames[$level] ?> Seviyesi
            </span>
            — Soru <?= $currentNo+1 ?>/<?= $totalQ ?>
        </span>
        <span class="test-score-live">
            <i class="fas fa-trophy"></i> <?= $_SESSION['test_score'] ?> Doğru
        </span>
    </div>

    <!-- Progress bar -->
    <div class="test-progress-bar">
        <div class="test-progress-fill" style="width:<?= round($currentNo/$totalQ*100) ?>%"></div>
    </div>

    <!-- Feedback -->
    <?php if($feedback): ?>
    <div class="message <?= $feedback['type']==='correct'?'success':'error' ?>" style="margin-bottom:1.5rem;">
        <?= $feedback['msg'] ?>
    </div>
    <?php endif; ?>

    <?php if($level === 'ileri'): ?>
        <h2 style="text-align:center; margin-bottom:0.5rem;">
            🔤 Bu 2 işaret birlikte ne anlama geliyor?
        </h2>
    <?php else: ?>
        <h2 style="text-align:center; margin-bottom:0.5rem;">
            🖐️ Bu işaret ne anlama geliyor?
        </h2>
    <?php endif; ?>

    <?php if(!empty($currentQ['hint'])): ?>
    <div style="text-align:center;">
        <span class="hint-badge">
            <i class="fas fa-lightbulb"></i> İpucu: <?= htmlspecialchars($currentQ['hint']) ?>
        </span>
    </div>
    <?php endif; ?>

    <!-- GIF ALANI -->
    <div class="test-gif-area" id="gifArea">
        <div class="loading-sign">İşaret yükleniyor...</div>
    </div>

    <!-- FORM: Tüm seviyeler çoktan seçmeli -->
    <form method="POST" id="testForm">
        <input type="hidden" name="test_action" value="answer">
        <input type="hidden" name="level" value="<?= htmlspecialchars($level ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <div class="test-options" id="optionsArea">
            <?php 
            $opts = $currentQ['options'];
            shuffle($opts);
            foreach($opts as $opt): ?>
                <button type="button" class="test-option" data-value="<?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($opt, ENT_QUOTES, 'UTF-8') ?>
                </button>
            <?php endforeach; ?>
        </div>
        <input type="hidden" name="answer" id="answerInput" value="">
        <div style="text-align:center; margin-top:1.5rem;">
            <button type="submit" class="btn-primary" id="submitBtn" disabled>
                <i class="fas fa-check"></i> Cevabı Onayla
            </button>
        </div>
    </form>

    <div style="text-align:center; margin-top:2rem;">
        <a href="test.php" class="btn-secondary" style="font-size:0.85rem;">
            <i class="fas fa-times"></i> Testi Bırak
        </a>
    </div>
</div>

<script>
const words = <?= json_encode(explode(' ', $currentQ['word'])) ?>;
const isAdvanced = <?= $level === 'ileri' ? 'true' : 'false' ?>;

async function loadGifs() {
    const area = document.getElementById('gifArea');
    area.innerHTML = '';

    if (isAdvanced) {
        // İleri seviye: 2 GIF yan yana, arada ok ile
        const container = document.createElement('div');
        container.className = 'dual-gif-container';

        for (let i = 0; i < words.length; i++) {
            const w = words[i];
            if (w === '') continue;

            const wrapper = document.createElement('div');
            wrapper.className = 'gif-wrapper';

            // Sıra numarası
            const num = document.createElement('div');
            num.className = 'gif-number';
            num.textContent = (i + 1).toString();
            wrapper.appendChild(num);

            try {
                const res  = await fetch(`get_sign.php?word=${encodeURIComponent(w)}&_=${Date.now()}`);
                const data = await res.json();

                if (data.url) {
                    const img = document.createElement('img');
                    img.src   = data.url;
                    img.className = 'test-gif';
                    img.alt   = `${i+1}. işaret`;
                    img.title = `${i+1}. işaret`;
                    wrapper.appendChild(img);
                } else {
                    showLettersInWrapper(wrapper, w);
                }
            } catch(e) {
                showLettersInWrapper(wrapper, w);
            }

            container.appendChild(wrapper);

            // Kelimeler arası ok ayırıcı
            if (i < words.length - 1) {
                const sep = document.createElement('div');
                sep.className = 'gif-separator';
                sep.innerHTML = '<i class="fas fa-plus" style="font-size:1.4rem;"></i>';
                container.appendChild(sep);
            }
        }
        area.appendChild(container);
    } else {
        // Başlangıç / Orta: Tek GIF
        const w = words[0];
        try {
            const res  = await fetch(`get_sign.php?word=${encodeURIComponent(w)}&_=${Date.now()}`);
            const data = await res.json();

            if (data.url) {
                const img = document.createElement('img');
                img.src   = data.url;
                img.className = 'test-gif';
                img.alt   = w;
                area.appendChild(img);
            } else {
                showLetters(area, w);
            }
        } catch(e) {
            showLetters(area, w);
        }
    }
}

function showLettersInWrapper(wrapper, word) {
    const validChars = 'abcçdefgğhıijklmnoöprsştuüvyzqwx';
    const wrap = document.createElement('div');
    wrap.style.cssText = 'display:flex; flex-wrap:wrap; gap:0.5rem; justify-content:center; padding:1rem; background:rgba(255,255,255,0.03); border-radius:16px; border:1px solid var(--glass-border); min-width:160px; min-height:160px; align-items:center;';
    for (const ch of word) {
        if (validChars.includes(ch)) {
            const img = document.createElement('img');
            img.src   = `images/${ch}.png`;
            img.className = 'letter-sign';
            img.alt   = ch;
            img.style.cssText = 'width:70px !important; height:70px !important;';
            wrap.appendChild(img);
        }
    }
    if (wrap.children.length > 0) wrapper.appendChild(wrap);
}

function showLetters(area, word) {
    const validChars = 'abcçdefgğhıijklmnoöprsştuüvyzqwx';
    const wrap = document.createElement('div');
    wrap.style.cssText = 'display:flex; flex-wrap:wrap; gap:0.5rem; justify-content:center;';
    for (const ch of word) {
        if (validChars.includes(ch)) {
            const img = document.createElement('img');
            img.src   = `images/${ch}.png`;
            img.className = 'letter-sign';
            img.alt   = ch;
            wrap.appendChild(img);
        }
    }
    if (wrap.children.length > 0) area.appendChild(wrap);
}

// Şık seçimi (event delegation)
document.addEventListener('DOMContentLoaded', function() {
    const optArea = document.getElementById('optionsArea');
    if (optArea) {
        optArea.addEventListener('click', function(e) {
            const btn = e.target.closest('.test-option');
            if (!btn) return;
            const val = btn.getAttribute('data-value');
            if (!val) return;

            // Önceki seçimi kaldır
            document.querySelectorAll('.test-option').forEach(b => b.classList.remove('active-choice'));
            btn.classList.add('active-choice');
            document.getElementById('answerInput').value = val;
            document.getElementById('submitBtn').disabled = false;
        });
    }
});

loadGifs();
</script>

<?php elseif ($mode === 'result'): ?>
<!-- ═══════════ SONUÇ EKRANI ═══════════ -->
<div class="test-card test-result-card">
    <?php
    $score    = $_SESSION['test_score'] ?? 0;
    $total    = count($_SESSION['test_questions'] ?? []);
    $pct      = $total > 0 ? round($score/$total*100) : 0;
    $wrong    = $_SESSION['test_wrong'] ?? [];
    $lname    = $levelNames[$level ?? 'baslangic'] ?? 'Test';

    if ($pct >= 90)     { $stars='⭐⭐⭐⭐⭐'; $msg='Mükemmel! Gerçek bir işaret dili ustasısın!'; $msgClass='success'; }
    elseif ($pct >= 70) { $stars='⭐⭐⭐⭐'; $msg='Çok iyi! Biraz daha çalışırsan mükemmel olacak.'; $msgClass='success'; }
    elseif ($pct >= 50) { $stars='⭐⭐⭐'; $msg='Fena değil! Not defterindeki yanlışları tekrar et.'; $msgClass='info'; }
    elseif ($pct >= 30) { $stars='⭐⭐'; $msg='Daha çok pratik yapman gerekiyor.'; $msgClass='warning'; }
    else                { $stars='⭐'; $msg='Endişelenme, pratikle gelişirsin!'; $msgClass='error'; }
    ?>

    <h1 style="font-size:2rem;"><?= $lname ?> Testi Tamamlandı!</h1>

    <div class="result-score score-pop"><?= $pct ?>%</div>
    <div class="result-stars"><?= $stars ?></div>
    <div class="message <?= $msgClass ?> result-message" style="display:inline-flex; max-width:500px;">
        <?= $msg ?>
    </div>

    <div style="display:flex; gap:2rem; justify-content:center; flex-wrap:wrap; margin:2rem 0;">
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:#34d399;"><?= $score ?></div>
            <div style="color:var(--text-muted); font-size:0.88rem;">Doğru</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:#f87171;"><?= $total-$score ?></div>
            <div style="color:var(--text-muted); font-size:0.88rem;">Yanlış</div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:2.5rem; font-weight:800; color:var(--purple-neon);"><?= $score*5 ?></div>
            <div style="color:var(--text-muted); font-size:0.88rem;">Puan Kazandın</div>
        </div>
    </div>

    <?php if (!empty($wrong)): ?>
    <div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); border-radius:16px; padding:1.5rem; margin:1.5rem 0; text-align:left;">
        <h3 style="color:#f87171; margin-bottom:1rem;"><i class="fas fa-book"></i> Not Defterine Eklendi</h3>
        <p style="color:var(--text-muted); font-size:0.88rem; margin-bottom:1rem;">Yanlış yaptığın <?= count($wrong) ?> soru not defterine kaydedildi:</p>
        <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
            <?php foreach($wrong as $w): ?>
                <span style="background:rgba(239,68,68,0.15); color:#f87171; padding:0.3rem 0.8rem; border-radius:99px; font-size:0.85rem; border:1px solid rgba(239,68,68,0.3);">
                    <?= htmlspecialchars($w) ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; margin-top:2rem;">
        <a href="test.php?level=<?= $level ?>&restart=1" class="btn-primary">
            <i class="fas fa-redo"></i> Tekrar Çöz
        </a>
        <?php if ($isLoggedIn && !empty($wrong)): ?>
        <a href="notebook.php" class="btn-primary" style="background: linear-gradient(135deg, #0891b2, #06b6d4); box-shadow: 0 4px 20px rgba(6,182,212,0.35);">
            <i class="fas fa-book-open"></i> Not Defterime Git
        </a>
        <?php endif; ?>
        <a href="test.php" class="btn-secondary">
            <i class="fas fa-list"></i> Seviye Seç
        </a>
    </div>
</div>
<?php endif; ?>

</main>

<?php include 'footer.php'; ?>
</body>
</html>
