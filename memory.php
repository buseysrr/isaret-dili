<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

// Puan kaydet
if (isset($_POST['save_score'])) {
    $score = (int)$_POST['score'];
    $moves = (int)$_POST['moves'];
    $stmt  = $conn->prepare("UPDATE users SET score = score + ? WHERE id = ?");
    $stmt->execute([$score, $_SESSION['user_id']]);
    echo json_encode(['ok'=>true]); exit();
}

$wordPairs = [
    ['word'=>'merhaba',     'hint'=>'Selam verme',     'img'=>'images/card_merhaba.png'],
    ['word'=>'teşekkürler', 'hint'=>'Minnet ifadesi',  'img'=>'images/card_tesekkurler.png'],
    ['word'=>'anne',        'hint'=>'Anne',             'img'=>'images/card_anne.png'],
    ['word'=>'baba',        'hint'=>'Baba',             'img'=>'images/card_baba.png'],
    ['word'=>'su',          'hint'=>'İçecek',           'img'=>'images/card_su.png'],
    ['word'=>'okul',        'hint'=>'Öğrenim yeri',     'img'=>'images/card_okul.png'],
    ['word'=>'mutlu',       'hint'=>'Duygu',            'img'=>'images/card_mutlu.png'],
    ['word'=>'ev',          'hint'=>'Yaşam yeri',       'img'=>'images/card_ev.png'],
];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hafıza Oyunu — İşaret Dili</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .memory-container { max-width:900px; margin:2.5rem auto; padding:0 1.5rem; }
        .memory-header {
            display:flex; justify-content:space-between; align-items:center;
            flex-wrap:wrap; gap:1rem; margin-bottom:2rem;
        }
        .memory-stats {
            display:flex; gap:1rem; flex-wrap:wrap;
        }
        .memory-stat {
            background: linear-gradient(135deg, rgba(124,58,237,0.4), rgba(6,182,212,0.3));
            border: 2px solid rgba(167,139,250,0.6);
            border-radius: 14px; padding: 0.8rem 1.6rem;
            text-align: center; min-width: 100px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.4), inset 0 0 12px rgba(124,58,237,0.3);
            backdrop-filter: blur(12px);
        }
        .memory-stat-num { font-size: 1.8rem; font-weight: 900; color: #fff; text-shadow: 0 0 12px rgba(167,139,250,0.8); }
        .memory-stat-label { font-size: 0.75rem; color: #cbd5e1; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }

        .memory-grid {
            display:grid;
            grid-template-columns: repeat(4, 1fr);
            grid-auto-rows: 220px;
            gap:1rem;
            perspective:1000px;
        }
        @media(max-width:600px) { 
            .memory-grid { grid-template-columns:repeat(3,1fr); grid-auto-rows: 140px; gap:0.6rem; } 
        }

        .mem-card {
            cursor: pointer;
            transform-style: preserve-3d;
            transition: transform 0.55s cubic-bezier(0.4,0,0.2,1), box-shadow 0.3s;
            border-radius: 18px;
            position: relative;
            height: 100%;
            width: 100%;
        }
        @media(max-width: 600px) { .mem-card { height: 130px; } }
        .mem-card:not(.flipped):not(.matched):hover {
            transform: rotateY(8deg) translateY(-4px);
            box-shadow: 0 12px 30px rgba(124,58,237,0.35);
        }
        .mem-card.flipped   { transform: rotateY(180deg); }
        .mem-card.matched   { transform: rotateY(180deg); pointer-events:none; }
        .mem-card.matched .card-front {
            border-color: rgba(16,185,129,0.8);
            box-shadow: 0 0 28px rgba(16,185,129,0.5), inset 0 0 20px rgba(16,185,129,0.1);
        }

        .card-front, .card-back {
            position: absolute; inset: 0;
            border-radius: 18px;
            backface-visibility: hidden;
            display: flex; align-items: center; justify-content: center;
            flex-direction: column; gap: 0.5rem;
            font-family: 'Outfit', sans-serif;
        }

        /* Kart Arkası */
        .card-back {
            background: linear-gradient(135deg, #7c3aed 0%, #06b6d4 100%);
            border: 2px solid rgba(255,255,255,0.25);
            box-shadow: inset 0 0 20px rgba(0,0,0,0.2), 0 8px 20px rgba(0,0,0,0.4);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-back::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, transparent 30%, rgba(255,255,255,0.2) 50%, transparent 70%);
            background-size: 200% 200%;
            animation: cardShimmer 2.5s infinite linear;
        }
        @keyframes cardShimmer {
            0%   { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .card-back:hover {
            border-color: rgba(255,255,255,0.6);
            box-shadow: inset 0 0 30px rgba(255,255,255,0.3), 0 10px 25px rgba(0,0,0,0.5);
            background: linear-gradient(135deg, #8b5cf6 0%, #0891b2 100%);
        }

        /* Kart Önyüzü — GIF */
        .card-front {
            background: rgba(15,10,35,0.95);
            transform: rotateY(180deg);
            padding: 0.5rem;
            border: 2px solid rgba(124,58,237,0.4);
            box-shadow: 0 4px 16px rgba(0,0,0,0.4);
        }
        .card-front img:not(.word-card-img) {
            width: 88%;
            max-height: 140px;
            object-fit: contain;
            border-radius: 10px;
            background: #fff;
        }

        /* Kelime Kartı — görsel ile */
        .card-front.word-card {
            background: linear-gradient(145deg, rgba(88,28,235,0.35), rgba(109,40,217,0.2));
            padding: 0.6rem;
            border-color: rgba(167,139,250,0.5);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }
        .card-front.word-card img.word-card-img {
            width: 80%;
            height: 110px;
            max-height: 110px;
            object-fit: cover;
            border-radius: 12px;
            background: rgba(255,255,255,0.08);
            filter: drop-shadow(0 4px 12px rgba(0,0,0,0.4));
            flex-shrink: 0;
        }
        @media(max-width:600px) {
            .card-front.word-card img.word-card-img { height: 60px; max-height: 60px; }
        }
        .card-front.word-card .word-card-label {
            font-size: 1rem;
            font-weight: 800;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 1px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }
        .card-front.word-card small {
            font-size: 0.72rem;
            color: rgba(196,181,253,0.8);
            font-weight: 400;
        }

        /* Loading skeleton */
        @keyframes skeletonPulse {
            0%,100% { opacity: 0.35; }
            50%     { opacity: 0.65; }
        }

        /* Win overlay */
        .win-overlay {
            display:none; position:fixed; inset:0;
            background:rgba(0,0,0,0.85); backdrop-filter:blur(10px);
            z-index:9999; align-items:center; justify-content:center; flex-direction:column;
            text-align:center;
        }
        .win-overlay.show { display:flex; animation:fadeSlideUp 0.4s ease; }
        .win-box {
            background:rgba(18,14,42,0.98); border:1px solid rgba(167,139,250,0.3);
            border-radius:28px; padding:3rem; max-width:440px; width:90%;
        }
    </style>
</head>
<body class="dark-theme">
<?php include 'header.php'; ?>

<main class="memory-container">
    <div class="memory-header">
        <div>
            <h1 style="text-align:left; font-size:2.2rem; margin-bottom:0.2rem; color:#ffffff !important; text-shadow:0 0 12px rgba(255,255,255,0.4) !important;">🧠 Hafıza Oyunu</h1>
            <p style="color:#cbd5e1 !important; font-size:1rem; text-shadow:0 0 5px rgba(255,255,255,0.2) !important;">İşaret GIF'ini eşleştir görseli ile!</p>
        </div>
        <div class="memory-stats">
            <div class="memory-stat">
                <div class="memory-stat-num" id="movesNum">0</div>
                <div class="memory-stat-label">Hamle</div>
            </div>
            <div class="memory-stat">
                <div class="memory-stat-num" id="pairsNum">0</div>
                <div class="memory-stat-label">Eşleşme</div>
            </div>
            <div class="memory-stat">
                <div class="memory-stat-num" id="timerNum">0</div>
                <div class="memory-stat-label">Saniye</div>
            </div>
        </div>
        <button onclick="initGame()" class="btn-primary" style="font-size:0.95rem; padding: 0.6rem 1.4rem; border-radius:12px; background:linear-gradient(135deg,#7c3aed,#a855f7); color:#fff; border:none; box-shadow:0 4px 15px rgba(124,58,237,0.4);">
            <i class="fas fa-redo"></i> Yenile
        </button>
    </div>

    <div class="memory-grid" id="memoryGrid"></div>
</main>

<!-- WIN overlay -->
<div class="win-overlay" id="winOverlay">
    <div class="win-box">
        <div style="font-size:4rem; margin-bottom:1rem;">🏆</div>
        <h2 style="font-size:2rem; color:#fff; margin-bottom:0.5rem;">Tebrikler!</h2>
        <p id="winMsg" style="color:var(--text-muted); margin-bottom:2rem;"></p>
        <div style="display:flex; gap:1rem; justify-content:center;">
            <button onclick="initGame(); document.getElementById('winOverlay').classList.remove('show');" class="btn-primary">
                <i class="fas fa-redo"></i> Tekrar Oyna
            </button>
            <a href="leaderboard.php" class="btn-secondary"><i class="fas fa-trophy"></i> Sıralama</a>
        </div>
    </div>
</div>

<script>
const wordPairs = <?= json_encode($wordPairs) ?>;
let flipped = [], matched = 0, moves = 0, timer = 0, timerInt = null, busy = false;
let cards = [];

async function initGame() {
    clearInterval(timerInt);
    flipped=[]; matched=0; moves=0; timer=0; busy=false;
    document.getElementById('movesNum').textContent='0';
    document.getElementById('pairsNum').textContent='0';
    document.getElementById('timerNum').textContent='0';
    document.getElementById('winOverlay').classList.remove('show');

    const grid = document.getElementById('memoryGrid');
    grid.innerHTML = '<div class="loading-sign" style="grid-column:1/-1;padding:3rem;justify-content:center;">GIF\'ler yükleniyor...</div>';

    // GIF URL'lerini önceden çek
    const pairs = shuffle([...wordPairs]).slice(0, 8);
    const loaded = [];
    for (const p of pairs) {
        let gifUrl = null;
        try {
            const res  = await fetch(`get_sign.php?word=${encodeURIComponent(p.word)}&_=${Date.now()}`);
            const data = await res.json();
            if (data.url) gifUrl = data.url;
        } catch(e) {}
        loaded.push({word:p.word, hint:p.hint, gifUrl, img:p.img});
    }

    // GIF + kelime kartlarını oluştur
    cards = [];
    for (const l of loaded) {
        cards.push({type:'gif',  word:l.word, gifUrl:l.gifUrl, hint:l.hint, img:l.img});
        cards.push({type:'word', word:l.word, gifUrl:l.gifUrl, hint:l.hint, img:l.img});
    }
    shuffle(cards);

    grid.innerHTML='';
    cards.forEach((c, idx) => {
        const card = document.createElement('div');
        card.className='mem-card';
        card.dataset.idx = idx;
        card.dataset.word = c.word;

        const back = document.createElement('div');
        back.className='card-back';
        back.innerHTML = '<i class="fas fa-question" style="font-size: 4rem; color: rgba(255,255,255,0.7); filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));"></i>';

        const front = document.createElement('div');
        if (c.type === 'gif') {
            front.className='card-front';
            if (c.gifUrl) {
                const img = document.createElement('img');
                img.src=c.gifUrl; img.alt=c.word; front.appendChild(img);
                const lbl=document.createElement('span'); lbl.style.cssText='font-size:0.68rem;color:var(--text-muted);'; lbl.textContent=c.hint; front.appendChild(lbl);
            } else {
                front.className='card-front word-card';
                front.innerHTML=`<i class="fas fa-hand-paper" style="font-size:2rem;color:var(--purple-neon);"></i><span>${c.word}</span>`;
            }
        } else {
            // KELIME KARTI — Artık görsel ile
            front.className='card-front word-card';
            if (c.img) {
                const cardImg = document.createElement('img');
                cardImg.src = c.img;
                cardImg.alt = c.word;
                cardImg.className = 'word-card-img';
                front.appendChild(cardImg);
            }
            const label = document.createElement('div');
            label.className = 'word-card-label';
            label.textContent = c.word;
            front.appendChild(label);
            const sub = document.createElement('small');
            sub.textContent = c.hint;
            front.appendChild(sub);
        }
        card.appendChild(back);
        card.appendChild(front);
        card.addEventListener('click', () => flipCard(card, idx));
        grid.appendChild(card);
    });

    // Timer başlat
    timerInt = setInterval(()=>{ timer++; document.getElementById('timerNum').textContent=timer; }, 1000);
}

function flipCard(card, idx) {
    if (busy || card.classList.contains('flipped') || card.classList.contains('matched')) return;
    card.classList.add('flipped');
    flipped.push({card, idx});

    if (flipped.length === 2) {
        moves++;
        document.getElementById('movesNum').textContent=moves;
        busy=true;
        const [a, b] = flipped;
        if (cards[a.idx].word === cards[b.idx].word && a.idx !== b.idx) {
            // Eşleşti!
            setTimeout(() => {
                a.card.classList.add('matched');
                b.card.classList.add('matched');
                matched++;
                document.getElementById('pairsNum').textContent=matched;
                flipped=[]; busy=false;
                if (matched === cards.length/2) winGame();
            }, 500);
        } else {
            setTimeout(() => {
                a.card.classList.remove('flipped');
                b.card.classList.remove('flipped');
                flipped=[]; busy=false;
            }, 1000);
        }
    }
}

function winGame() {
    clearInterval(timerInt);
    const bonus = Math.max(0, 500 - moves*5 - timer);
    document.getElementById('winMsg').textContent=
        `${matched} eşleşme · ${moves} hamle · ${timer}s · +${bonus} puan kazandın!`;
    document.getElementById('winOverlay').classList.add('show');

    fetch('memory.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`save_score=1&score=${bonus}&moves=${moves}`
    });
}

function shuffle(arr) {
    for (let i=arr.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[arr[i],arr[j]]=[arr[j],arr[i]];}
    return arr;
}

initGame();
</script>

<?php include 'footer.php'; ?>
</body>
</html>
