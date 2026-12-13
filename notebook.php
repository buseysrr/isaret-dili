<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// ─── Otomatik Hata Notlarını Sil ────────────────
if (isset($_POST['delete_id'])) {
    $stmt = $conn->prepare("DELETE FROM notebook WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$_POST['delete_id'], $userId]);
    header("Location: notebook.php");
    exit();
}

// ─── Tüm Otomatik Hata Notlarını Sil ────────────
if (isset($_POST['delete_all'])) {
    $stmt = $conn->prepare("DELETE FROM notebook WHERE user_id = ?");
    $stmt->execute([$userId]);
    header("Location: notebook.php");
    exit();
}

// ─── Kişisel Not Ekleme ─────────────────────────
if (isset($_POST['add_personal_note'])) {
    $title   = trim($_POST['note_title'] ?? '');
    $content = trim($_POST['note_content'] ?? '');
    $color   = $_POST['note_color'] ?? '#7c3aed'; // varsayılan mor

    if (!empty($title) && !empty($content)) {
        $stmt = $conn->prepare("INSERT INTO user_notes (user_id, title, content, color) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $title, $content, $color]);
    }
    header("Location: notebook.php?tab=personal");
    exit();
}

// ─── Kişisel Not Silme ──────────────────────────
if (isset($_POST['delete_personal_note'])) {
    $stmt = $conn->prepare("DELETE FROM user_notes WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$_POST['note_id'], $userId]);
    header("Location: notebook.php?tab=personal");
    exit();
}

// ─── Otomatik Hata Notlarını Getir ──────────────
$filter = isset($_GET['level']) && in_array($_GET['level'], ['baslangic','orta','ileri']) ? $_GET['level'] : null;
$tab    = isset($_GET['tab']) && $_GET['tab'] === 'personal' ? 'personal' : 'mistakes';

if ($filter) {
    $stmt = $conn->prepare("SELECT * FROM notebook WHERE user_id = ? AND level = ? ORDER BY wrong_count DESC, last_wrong DESC");
    $stmt->execute([$userId, $filter]);
} else {
    $stmt = $conn->prepare("SELECT * FROM notebook WHERE user_id = ? ORDER BY wrong_count DESC, last_wrong DESC");
    $stmt->execute([$userId]);
}
$notes = $stmt->fetchAll();

// ─── Kişisel Notları Getir ──────────────────────
$pStmt = $conn->prepare("SELECT * FROM user_notes WHERE user_id = ? ORDER BY created_at DESC");
$pStmt->execute([$userId]);
$personalNotes = $pStmt->fetchAll();

// ─── İstatistikler ──────────────────────────────
$statsStmt = $conn->prepare("SELECT level, COUNT(*) as cnt, SUM(wrong_count) as total_wrong FROM notebook WHERE user_id = ? GROUP BY level");
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetchAll(PDO::FETCH_ASSOC);
$statsMap = [];
foreach($stats as $s) $statsMap[$s['level']] = $s;

$levelNames  = ['baslangic'=>'Başlangıç','orta'=>'Orta','ileri'=>'İleri'];
$levelColors = ['baslangic'=>'#10b981',  'orta'=>'#f59e0b','ileri'=>'#ef4444'];
$levelIcons  = ['baslangic'=>'🌱',        'orta'=>'⚡',     'ileri'=>'🔥'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Not Defterim — İşaret Dili</title>
    <meta name="description" content="Testte yanlış yaptığın sorular ve kişisel notların.">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .preview-popup {
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex; align-items: center; justify-content: center;
            opacity: 0; pointer-events: none;
            transition: opacity 0.3s;
        }
        .preview-popup.open { opacity: 1; pointer-events: all; }
        .preview-inner {
            background: rgba(18,14,42,0.98);
            border: 1px solid rgba(167,139,250,0.3);
            border-radius: 24px;
            padding: 2.5rem;
            max-width: 600px; width: 90%;
            text-align: center;
            position: relative;
            animation: fadeSlideUp 0.3s ease;
        }
        .preview-close {
            position: absolute; top: 1rem; right: 1rem;
            background: rgba(255,255,255,0.08);
            border: none; color: #fff;
            width: 36px; height: 36px;
            border-radius: 50%; cursor: pointer;
            font-size: 1.1rem;
            transition: all 0.2s;
        }
        .preview-close:hover { background: rgba(239,68,68,0.3); }
        .preview-gifs { display: flex; flex-wrap: wrap; gap: 1rem; justify-content: center; min-height: 120px; margin: 1.5rem 0; }
        .preview-gif-img { height: 160px; max-width: 200px; border-radius: 14px; background: #fff; object-fit: contain; border: 2px solid rgba(167,139,250,0.3); }

        /* Yeni Tab Tasarımı */
        .notebook-tabs {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--glass-border);
            padding-bottom: 1rem;
        }
        .n-tab {
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-family: 'Outfit', sans-serif;
            font-size: 1.1rem;
            padding: 0.8rem 2rem;
            cursor: pointer;
            border-radius: 99px;
            transition: var(--transition);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .n-tab:hover { background: rgba(255,255,255,0.05); color: #fff; }
        .n-tab.active { background: linear-gradient(135deg, var(--purple-primary), var(--purple-bright)); color: #fff; box-shadow: 0 4px 15px rgba(124,58,237,0.4); }

        /* Kişisel Notlar Grid */
        .p-notes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .p-note-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 1.5rem;
            position: relative;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .p-note-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 6px;
            background: var(--note-color, #7c3aed);
        }
        .p-note-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.4);
            border-color: rgba(255,255,255,0.2);
        }
        .p-note-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 0.8rem;
            padding-right: 2rem;
        }
        .p-note-content {
            color: var(--text-secondary);
            font-size: 0.95rem;
            line-height: 1.6;
            flex-grow: 1;
            white-space: pre-wrap;
        }
        .p-note-date {
            margin-top: 1rem;
            font-size: 0.75rem;
            color: var(--text-muted);
            border-top: 1px solid rgba(255,255,255,0.05);
            padding-top: 0.8rem;
        }
        .p-note-delete {
            position: absolute;
            top: 1rem; right: 1rem;
            background: transparent;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            transition: var(--transition);
            font-size: 1.1rem;
        }
        .p-note-delete:hover { color: #f87171; transform: scale(1.1); }

        /* Yeni Not Ekleme Formu */
        .add-note-card {
            background: rgba(124,58,237,0.05);
            border: 2px dashed rgba(167,139,250,0.3);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            transition: var(--transition);
        }
        .add-note-card:hover {
            border-color: rgba(167,139,250,0.6);
            background: rgba(124,58,237,0.08);
        }
        .color-picker {
            display: flex; gap: 0.5rem; margin-top: 0.5rem;
        }
        .color-opt {
            width: 24px; height: 24px; border-radius: 50%;
            cursor: pointer; border: 2px solid transparent;
            transition: transform 0.2s;
        }
        .color-opt.active { border-color: #fff; transform: scale(1.2); }
    </style>
</head>
<body class="dark-theme">
<?php include 'header.php'; ?>

<main class="main-container notebook-container">

    <div style="text-align:center; margin-bottom:2rem;">
        <h1><i class="fas fa-book" style="font-size:2rem; margin-right:0.5rem;"></i>Not Defterim</h1>
        <p style="color:var(--text-muted);">Test hatalarını analiz et ve kendine özel notlar al!</p>
    </div>

    <!-- TABS -->
    <div class="notebook-tabs">
        <button class="n-tab <?= $tab==='mistakes'?'active':'' ?>" onclick="switchTab('mistakes')">
            <i class="fas fa-chart-bar"></i> Test Analizi & Hatalar
        </button>
        <button class="n-tab <?= $tab==='personal'?'active':'' ?>" onclick="switchTab('personal')">
            <i class="fas fa-edit"></i> Kişisel Notlarım
        </button>
    </div>

    <!-- 1. TAB: TEST ANALİZİ -->
    <div id="tab-mistakes" style="display: <?= $tab==='mistakes'?'block':'none' ?>;">
        <!-- İstatistik kartları -->
        <div class="admin-dashboard-stats" style="margin-bottom:2rem;">
            <?php foreach(['baslangic','orta','ileri'] as $lv): 
                $cnt = $statsMap[$lv]['cnt'] ?? 0;
                $tw  = $statsMap[$lv]['total_wrong'] ?? 0;
            ?>
            <div class="stat-card" style="border-left-color:<?= $levelColors[$lv] ?>;">
                <span style="font-size:2.5rem; display:block; margin-bottom:0.5rem;"><?= $levelIcons[$lv] ?></span>
                <h3 style="font-size:1.8rem; color:<?= $levelColors[$lv] ?>; -webkit-text-fill-color:<?= $levelColors[$lv] ?>;"><?= $cnt ?></h3>
                <p><?= $levelNames[$lv] ?> Seviyesi</p>
                <p style="font-size:0.78rem; color:rgba(255,255,255,0.3);"><?= $tw ?> toplam yanlış</p>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Filtre + Aksiyonlar -->
        <div class="notebook-card">
            <div class="notebook-header">
                <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                    <a href="notebook.php?tab=mistakes" class="<?= !$filter ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:0.85rem; padding:0.6rem 1.3rem;">
                        <i class="fas fa-list"></i> Tümü (<?= count($notes) ?>)
                    </a>
                    <?php foreach(['baslangic','orta','ileri'] as $lv): ?>
                    <a href="notebook.php?tab=mistakes&level=<?= $lv ?>" class="<?= $filter===$lv ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:0.85rem; padding:0.6rem 1.3rem; background:<?= $filter===$lv ? $levelColors[$lv] : 'transparent' ?>;">
                        <?= $levelIcons[$lv] ?> <?= $levelNames[$lv] ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($notes)): ?>
                <form method="POST" onsubmit="return confirm('Tüm test notları silinsin mi?')">
                    <input type="hidden" name="delete_all" value="1">
                    <button type="submit" class="btn-danger" style="font-size:0.85rem; padding:0.6rem 1.3rem;">
                        <i class="fas fa-trash"></i> Tümünü Temizle
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <?php if (empty($notes)): ?>
            <div class="notebook-empty">
                <div class="notebook-empty-icon">🎉</div>
                <h3 style="color:var(--text-muted);">Hiç hatan yok!</h3>
                <p style="margin-top:0.5rem;">Teste girip yanlış yaptığın sorular otomatik olarak buraya kaydedilir.</p>
                <a href="test.php" class="btn-primary" style="display:inline-flex; margin-top:1.5rem;">
                    <i class="fas fa-tasks"></i> Teste Başla
                </a>
            </div>
            <?php else: ?>
            <div class="notebook-list">
                <?php foreach ($notes as $note): 
                    $lc = $levelColors[$note['level']] ?? '#7c3aed';
                    $ln = $levelNames[$note['level']] ?? $note['level'];
                    $li = $levelIcons[$note['level']] ?? '📝';
                    $wordsArr = explode(' ', $note['question_word']);
                ?>
                <div class="notebook-item" onclick="previewWord('<?= htmlspecialchars(json_encode($wordsArr), ENT_QUOTES) ?>', '<?= htmlspecialchars($note['question_word']) ?>')">
                    <div class="notebook-item-left">
                        <div>
                            <div class="notebook-word"><?= htmlspecialchars($note['question_word']) ?></div>
                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:0.2rem;">
                                <i class="fas fa-clock"></i> <?= date('d.m.Y', strtotime($note['last_wrong'])) ?>
                            </div>
                        </div>
                        <span class="notebook-level" style="background:<?= $lc ?>22; color:<?= $lc ?>; border:1px solid <?= $lc ?>44;">
                            <?= $li ?> <?= $ln ?>
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:0.8rem;">
                        <span class="notebook-wrong-count">
                            <i class="fas fa-times-circle"></i> <?= $note['wrong_count'] ?> yanlış
                        </span>
                        <span style="color:var(--purple-neon); font-size:0.82rem; opacity:0.7;">
                            <i class="fas fa-eye"></i> İşareti gör
                        </span>
                        <form method="POST" onclick="event.stopPropagation()" onsubmit="return confirm('Bu not silinsin mi?')">
                            <input type="hidden" name="delete_id" value="<?= $note['id'] ?>">
                            <button type="submit" class="btn-action delete" title="Sil" style="background:transparent;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:2rem; text-align:center;">
                <a href="test.php" class="btn-primary">
                    <i class="fas fa-redo"></i> Bu Kelimeleri Test Et
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2. TAB: KİŞİSEL NOTLAR -->
    <div id="tab-personal" style="display: <?= $tab==='personal'?'block':'none' ?>;">
        
        <!-- Not Ekleme Alanı -->
        <div class="add-note-card">
            <h3 style="color:#fff; margin-bottom:1rem;"><i class="fas fa-plus-circle" style="color:var(--purple-bright); margin-right:0.5rem;"></i>Yeni Not Ekle</h3>
            <form method="POST">
                <input type="hidden" name="add_personal_note" value="1">
                <input type="hidden" name="note_color" id="noteColor" value="#7c3aed">
                
                <div class="form-group">
                    <input type="text" name="note_title" placeholder="Not Başlığı (örn: Akrabalar Konusu)" required style="background:rgba(0,0,0,0.4); border:1px solid var(--glass-border);">
                </div>
                <div class="form-group" style="margin-bottom:1rem;">
                    <textarea name="note_content" placeholder="İçeriği buraya yazın..." required style="background:rgba(0,0,0,0.4); border:1px solid var(--glass-border); min-height:80px;"></textarea>
                </div>
                
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                    <div>
                        <span style="font-size:0.85rem; color:var(--text-muted); display:block;">Etiket Rengi:</span>
                        <div class="color-picker">
                            <div class="color-opt active" style="background:#7c3aed;" onclick="setColor(this, '#7c3aed')"></div>
                            <div class="color-opt" style="background:#10b981;" onclick="setColor(this, '#10b981')"></div>
                            <div class="color-opt" style="background:#f59e0b;" onclick="setColor(this, '#f59e0b')"></div>
                            <div class="color-opt" style="background:#ef4444;" onclick="setColor(this, '#ef4444')"></div>
                            <div class="color-opt" style="background:#3b82f6;" onclick="setColor(this, '#3b82f6')"></div>
                            <div class="color-opt" style="background:#ec4899;" onclick="setColor(this, '#ec4899')"></div>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary" style="padding:0.6rem 1.5rem; font-size:0.9rem;">
                        <i class="fas fa-save"></i> Kaydet
                    </button>
                </div>
            </form>
        </div>

        <!-- Notlar Listesi -->
        <?php if (empty($personalNotes)): ?>
            <div class="notebook-empty" style="border:1px solid var(--glass-border); border-radius:20px; background:var(--glass-bg);">
                <div class="notebook-empty-icon">📝</div>
                <h3 style="color:var(--text-muted);">Henüz kişisel notun yok.</h3>
                <p style="margin-top:0.5rem;">Yukarıdaki formu kullanarak ilk notunu ekleyebilirsin.</p>
            </div>
        <?php else: ?>
            <div class="p-notes-grid">
                <?php foreach($personalNotes as $pnote): ?>
                <div class="p-note-card" style="--note-color: <?= htmlspecialchars($pnote['color']) ?>;">
                    <form method="POST" onsubmit="return confirm('Bu notu silmek istediğine emin misin?')">
                        <input type="hidden" name="delete_personal_note" value="1">
                        <input type="hidden" name="note_id" value="<?= $pnote['id'] ?>">
                        <button type="submit" class="p-note-delete"><i class="fas fa-times"></i></button>
                    </form>
                    <div class="p-note-title"><?= htmlspecialchars($pnote['title']) ?></div>
                    <div class="p-note-content"><?= htmlspecialchars($pnote['content']) ?></div>
                    <div class="p-note-date"><i class="fas fa-calendar-alt"></i> <?= date('d.m.Y H:i', strtotime($pnote['created_at'])) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

</main>

<!-- Preview Popup -->
<div class="preview-popup" id="previewPopup" onclick="closePreview(event)">
    <div class="preview-inner" onclick="event.stopPropagation()">
        <button class="preview-close" onclick="closePreview()"><i class="fas fa-times"></i></button>
        <h2 id="previewTitle" style="font-size:1.4rem; margin-bottom:0.5rem;"></h2>
        <p style="color:var(--text-muted); font-size:0.85rem; margin-bottom:0.5rem;">İşaret dili gösterimi</p>
        <div class="preview-gifs" id="previewGifs">
            <div class="loading-sign">Yükleniyor...</div>
        </div>
        <a href="test.php" class="btn-primary" style="font-size:0.88rem;">
            <i class="fas fa-tasks"></i> Teste Git
        </a>
    </div>
</div>

<script>
function switchTab(tabId) {
    // URL'yi güncelle
    const url = new URL(window.location);
    url.searchParams.set('tab', tabId);
    window.history.pushState({}, '', url);

    document.querySelectorAll('.n-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('[id^="tab-"]').forEach(c => c.style.display = 'none');
    
    document.querySelector(`button[onclick="switchTab('${tabId}')"]`).classList.add('active');
    document.getElementById(`tab-${tabId}`).style.display = 'block';
}

function setColor(el, color) {
    document.querySelectorAll('.color-opt').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('noteColor').value = color;
}

async function previewWord(wordsJson, label) {
    const words = JSON.parse(wordsJson);
    const popup = document.getElementById('previewPopup');
    const gifs  = document.getElementById('previewGifs');
    document.getElementById('previewTitle').textContent = label;
    gifs.innerHTML = '<div class="loading-sign">Yükleniyor...</div>';
    popup.classList.add('open');

    gifs.innerHTML = '';
    for (let i = 0; i < words.length; i++) {
        const w = words[i];
        if (!w) continue;
        try {
            const res  = await fetch(`get_sign.php?word=${encodeURIComponent(w)}&_=${Date.now()}`);
            const data = await res.json();
            if (data.url) {
                const img = document.createElement('img');
                img.src   = data.url;
                img.className = 'preview-gif-img';
                img.alt   = w;
                gifs.appendChild(img);
            } else {
                showLettersFallback(gifs, w);
            }
        } catch(e) {
            showLettersFallback(gifs, w);
        }
        if (words.length > 1 && i < words.length-1) {
            const sep = document.createElement('div');
            sep.innerHTML = '<i class="fas fa-arrow-right" style="color:var(--text-muted); font-size:1.2rem; align-self:center;"></i>';
            sep.style.display = 'flex';
            gifs.appendChild(sep);
        }
    }
}

function showLettersFallback(area, word) {
    const valid = 'abcçdefgğhıijklmnoöprsştuüvyzqwx';
    const wrap  = document.createElement('div');
    wrap.style.cssText = 'display:flex;flex-wrap:wrap;gap:0.4rem;justify-content:center;';
    for (const ch of word) {
        if (valid.includes(ch)) {
            const img = document.createElement('img');
            img.src   = `images/${ch}.png`;
            img.style.cssText = 'width:70px;height:70px;border-radius:10px;border:1px solid rgba(255,255,255,0.1);background:#fff;object-fit:contain;';
            img.alt   = ch;
            wrap.appendChild(img);
        }
    }
    area.appendChild(wrap);
}

function closePreview(e) {
    if (!e || e.target === document.getElementById('previewPopup')) {
        document.getElementById('previewPopup').classList.remove('open');
    }
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closePreview(); });
</script>

<?php include 'footer.php'; ?>
</body>
</html>
