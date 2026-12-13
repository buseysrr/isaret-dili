<?php
session_start();
require_once 'config.php';

if(isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
}

// İstatistikler
try {
    $totalUsers  = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalSearch = $conn->query("SELECT COUNT(*) FROM search_history")->fetchColumn();
    $totalTests  = $conn->query("SELECT COUNT(*) FROM test_results")->fetchColumn();
} catch(Exception $e) {
    $totalUsers = $totalSearch = $totalTests = 0;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Türk İşaret Dili Çeviri — Ana Sayfa</title>
    <meta name="description" content="Türk İşaret Dili öğrenin, çeviri yapın, test çözün ve oyun oynayın.">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    /* ══ ANA LAYOUT: Sol Sidebar + Sağ İçerik ══ */
    .home-layout {
        display: grid;
        grid-template-columns: 340px 1fr;
        gap: 2rem;
        max-width: 1260px;
        margin: 1.5rem auto;
        padding: 0 1.5rem;
        align-items: start;
    }
    @media(max-width: 1050px) {
        .home-layout { grid-template-columns: 1fr; }
    }

    /* ── Sidebar Genel ── */
    .home-sidebar { position: sticky; top: 80px; }

    .sc { /* sidebar card */
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        padding: 1.4rem 1.6rem;
        margin-bottom: 1.2rem;
        overflow: hidden;
        position: relative;
        transition: var(--transition);
    }
    .sc:hover { border-color: var(--glass-border-bright); }

    .sc-title {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.8px;
        color: var(--text-muted);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .sc-title i { color: var(--purple-neon); font-size: 0.85rem; }

    /* ── Sosyal Fotoğraf Kartı ── */
    .social-photo-card {
        border-radius: 20px;
        overflow: hidden;
        cursor: pointer;
        position: relative;
    }
    .social-photo-card img {
        width: 100%;
        height: 200px;
        object-fit: cover;
        display: block;
        transition: transform 0.5s ease;
        border-radius: 20px;
    }
    .social-photo-card:hover img { transform: scale(1.04); }
    .social-photo-overlay {
        position: absolute;
        bottom: 0; left: 0; right: 0;
        background: linear-gradient(transparent, rgba(10,5,25,0.92));
        padding: 1.5rem 1.2rem 1rem;
        border-radius: 0 0 20px 20px;
    }
    .social-photo-label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #fff;
        line-height: 1.3;
    }
    .social-photo-sub {
        font-size: 0.75rem;
        color: rgba(196,181,253,0.85);
        margin-top: 0.3rem;
    }

    /* Fotoğraf slider */
    .photo-slider { position: relative; border-radius: 20px; overflow: hidden; }
    .photo-slide { display: none; }
    .photo-slide.active { display: block; animation: fadeSlideUp 0.4s ease; }
    .photo-nav {
        position: absolute;
        bottom: 12px; right: 12px;
        display: flex; gap: 0.35rem; z-index: 5;
    }
    .photo-dot {
        width: 7px; height: 7px;
        border-radius: 50%;
        background: rgba(255,255,255,0.3);
        border: none; cursor: pointer;
        padding: 0; transition: all 0.25s;
    }
    .photo-dot.active { background: #fff; transform: scale(1.3); }

    /* ── Alıntı ── */
    .quote-block {
        border-left: 3px solid var(--purple-bright);
        padding-left: 1rem;
        margin-bottom: 0.8rem;
    }
    .quote-text-sm {
        font-size: 0.88rem;
        font-style: italic;
        color: var(--text-secondary);
        line-height: 1.65;
        position: relative;
    }
    .quote-text-sm::before {
        content: '\201C';
        font-size: 2.5rem;
        color: var(--purple-neon);
        opacity: 0.25;
        position: absolute;
        top: -0.8rem;
        left: -0.3rem;
        font-family: Georgia,serif;
        line-height: 1;
    }
    .quote-author-sm {
        display: flex; align-items:center; gap: 0.5rem; margin-top: 0.7rem;
    }
    .qa-avatar {
        width: 30px; height: 30px; border-radius: 50%;
        display: flex; align-items:center; justify-content:center;
        font-size: 0.9rem; flex-shrink: 0;
    }
    .qa-name { font-weight: 700; font-size: 0.8rem; color: var(--text-primary); }
    .qa-role { font-size: 0.68rem; color: var(--text-muted); }

    /* Quote slider */
    .quote-slide-sm { display: none; }
    .quote-slide-sm.active { display: block; animation: fadeSlideUp 0.4s ease; }
    .quote-dots-sm { display: flex; gap: 0.4rem; margin-top: 0.9rem; }
    .qdot { width: 5px; height: 5px; border-radius: 50%; background: var(--glass-border); border:none; cursor:pointer; padding:0; transition:all 0.25s; }
    .qdot.active { background: var(--purple-bright); transform: scale(1.4); }

    /* ── Öncüler listesi ── */
    .pioneer-item {
        display: flex; gap: 0.8rem; padding: 0.7rem 0;
        border-bottom: 1px solid var(--glass-border);
        align-items: flex-start;
        transition: all 0.2s;
    }
    .pioneer-item:last-child { border-bottom: none; }
    .pioneer-item:hover { padding-left: 0.4rem; }
    .pi-emoji { font-size: 1.7rem; flex-shrink:0; filter:drop-shadow(0 0 6px rgba(124,58,237,0.4)); }
    .pi-name  { font-weight: 700; font-size: 0.85rem; color: var(--text-primary); }
    .pi-desc  { font-size: 0.72rem; color: var(--text-muted); line-height: 1.4; margin-top:0.15rem; }
    .pi-year  { font-size: 0.65rem; color: var(--purple-neon); background:rgba(124,58,237,0.1); padding:0.1rem 0.45rem; border-radius:99px; display:inline-block; margin-top:0.25rem; }

    /* ── İstatistik ── */
    .stat-row { display:flex; justify-content:space-between; align-items:center; padding:0.55rem 0; border-bottom:1px solid var(--glass-border); }
    .stat-row:last-child { border-bottom:none; }
    .stat-lbl { font-size:0.8rem; color:var(--text-muted); display:flex; align-items:center; gap:0.45rem; }
    .stat-val { font-weight:800; font-size:1rem; color:var(--purple-neon); }

    /* ── Hızlı erişim ── */
    .qa-grid { display:grid; grid-template-columns:1fr 1fr; gap:0.6rem; }
    .qa-btn {
        display:flex; flex-direction:column; align-items:center; gap:0.35rem;
        padding:0.85rem 0.5rem;
        border-radius:14px; border:1px solid var(--glass-border);
        background:rgba(0,0,0,0.2);
        text-decoration:none; color:var(--text-secondary);
        font-size:0.78rem; font-weight:600;
        transition:all 0.25s; text-align:center;
    }
    .qa-btn i { font-size:1.35rem; }
    .qa-btn:hover { border-color:var(--glass-border-bright); background:rgba(124,58,237,0.12); color:#fff; transform:translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,0.3); }

    /* ══ Sağ Alan: Çeviri ══ */
    .home-main {}
    </style>
</head>
<body class="dark-theme">
    <?php include 'header.php'; ?>

    <div class="home-layout">

        <!-- ════════════════════════════════════
             SOL SIDEBAR — Sosyal & İlham İçeriği
             ════════════════════════════════════ -->
        <aside class="home-sidebar">

            <!-- ── Fotoğraf Slider ── -->
            <div class="sc" style="padding:0; border-radius:20px;">
                <div class="photo-slider" id="photoSlider">

                    <div class="photo-slide active social-photo-card">
                        <img src="images/social_child.png" alt="İşaret dili öğrenen çocuk">
                        <div class="social-photo-overlay">
                            <div class="social-photo-label">🤟 Eller Konuşuyor</div>
                            <div class="social-photo-sub">Her el bir kelime, her kelime bir umuttur</div>
                        </div>
                    </div>

                    <div class="photo-slide social-photo-card">
                        <img src="images/social_hands.png" alt="İşaret dili topluluğu">
                        <div class="social-photo-overlay">
                            <div class="social-photo-label">🌍 Bir Dil, Bir Topluluk</div>
                            <div class="social-photo-sub">İşaret dili herkesi birleştirir</div>
                        </div>
                    </div>

                    <div class="photo-slide social-photo-card">
                        <img src="images/social_school.png" alt="Çocuklar işaret dili öğreniyor">
                        <div class="social-photo-overlay">
                            <div class="social-photo-label">📚 Öğrenmek Her Çocuğun Hakkı</div>
                            <div class="social-photo-sub">Kapsayıcı eğitim, daha güçlü bir toplum</div>
                        </div>
                    </div>

                </div>
                <div class="photo-nav">
                    <button class="photo-dot active" onclick="gotoPhoto(0)"></button>
                    <button class="photo-dot" onclick="gotoPhoto(1)"></button>
                    <button class="photo-dot" onclick="gotoPhoto(2)"></button>
                </div>
            </div>

            <!-- ── İlham Sözleri ── -->
            <div class="sc">
                <div class="sc-title"><i class="fas fa-quote-left"></i> İlham Veren Sözler</div>

                <div id="quoteSlideSm">

                    <div class="quote-slide-sm active">
                        <div class="quote-block">
                            <div class="quote-text-sm">Sağırlık beni duyamaz yapmaz; sadece farklı bir şekilde duymamı sağlar.</div>
                        </div>
                        <div class="quote-author-sm">
                            <div class="qa-avatar" style="background:linear-gradient(135deg,#7c3aed,#a855f7);">📚</div>
                            <div><div class="qa-name">Helen Keller</div><div class="qa-role">Aktivist & Yazar</div></div>
                        </div>
                    </div>

                    <div class="quote-slide-sm">
                        <div class="quote-block">
                            <div class="quote-text-sm">İşaret dili bir engel değil; bir kültür, bir kimlik ve bir topluluktur.</div>
                        </div>
                        <div class="quote-author-sm">
                            <div class="qa-avatar" style="background:linear-gradient(135deg,#059669,#10b981);">🎬</div>
                            <div><div class="qa-name">Marlee Matlin</div><div class="qa-role">Oscar Ödüllü Aktris</div></div>
                        </div>
                    </div>

                    <div class="quote-slide-sm">
                        <div class="quote-block">
                            <div class="quote-text-sm">Sesim kulağımda değil, ellerimde yaşıyor. İki el bir dünyayı anlatabilir.</div>
                        </div>
                        <div class="quote-author-sm">
                            <div class="qa-avatar" style="background:linear-gradient(135deg,#d97706,#f59e0b);">✋</div>
                            <div><div class="qa-name">Nyle DiMarco</div><div class="qa-role">Model & İşaret Dili Savunucusu</div></div>
                        </div>
                    </div>

                    <div class="quote-slide-sm">
                        <div class="quote-block">
                            <div class="quote-text-sm">Müzik işitmekten değil, hissetmekten gelir. Ben tüm vücudumla duyarım.</div>
                        </div>
                        <div class="quote-author-sm">
                            <div class="qa-avatar" style="background:linear-gradient(135deg,#dc2626,#ef4444);">🎵</div>
                            <div><div class="qa-name">Evelyn Glennie</div><div class="qa-role">Dünyaca Ünlü Müzisyen</div></div>
                        </div>
                    </div>

                </div>
                <div class="quote-dots-sm">
                    <button class="qdot active" onclick="goQuote(0)"></button>
                    <button class="qdot" onclick="goQuote(1)"></button>
                    <button class="qdot" onclick="goQuote(2)"></button>
                    <button class="qdot" onclick="goQuote(3)"></button>
                </div>
            </div>

            <!-- ── İşitme Engelli Öncüler ── -->
            <div class="sc">
                <div class="sc-title"><i class="fas fa-star"></i> Tarihte İzler Bırakan İşitme Engelliler</div>

                <div class="pioneer-item">
                    <div class="pi-emoji">🎼</div>
                    <div>
                        <div class="pi-name">Ludwig van Beethoven</div>
                        <div class="pi-desc">9. Senfoni'yi tamamen sağır olduğu dönemde besteledi. Tarihin en büyük müzisyenlerinden.</div>
                        <span class="pi-year">1770–1827</span>
                    </div>
                </div>

                <div class="pioneer-item">
                    <div class="pi-emoji">📚</div>
                    <div>
                        <div class="pi-name">Helen Keller</div>
                        <div class="pi-desc">Hem sağır hem görme engelli. İlk sağır-kör üniversite mezunu, yazar ve dünya çapında aktivist.</div>
                        <span class="pi-year">1880–1968</span>
                    </div>
                </div>

                <div class="pioneer-item">
                    <div class="pi-emoji">🎨</div>
                    <div>
                        <div class="pi-name">Francisco Goya</div>
                        <div class="pi-desc">En ünlü İspanyol ressamı. 46 yaşında işitmesini kaybetti ve en güçlü eserlerini bu dönemde yarattı.</div>
                        <span class="pi-year">1746–1828</span>
                    </div>
                </div>

                <div class="pioneer-item">
                    <div class="pi-emoji">🎬</div>
                    <div>
                        <div class="pi-name">Marlee Matlin</div>
                        <div class="pi-desc">Oscar kazanan tek sağır oyuncu. Dünya genelinde işaret dili farkındalığı için mücadele ediyor.</div>
                        <span class="pi-year">1965–günümüz</span>
                    </div>
                </div>

                <div class="pioneer-item">
                    <div class="pi-emoji">🏊</div>
                    <div>
                        <div class="pi-name">Terence Parkin</div>
                        <div class="pi-desc">Doğuştan sağır Güney Afrikalı yüzücü. Sidney 2000 Olimpiyatları'nda gümüş madalya aldı.</div>
                        <span class="pi-year">1980–günümüz</span>
                    </div>
                </div>
            </div>

            <!-- ── Farkındalık Kartı ── -->
            <div class="sc" style="background:linear-gradient(135deg,rgba(124,58,237,0.12),rgba(6,182,212,0.07)); border-color:rgba(124,58,237,0.2);">
                <div class="sc-title"><i class="fas fa-heart" style="color:#ec4899;"></i> Biliyor Muydunuz?</div>
                <div style="font-size:0.83rem; color:var(--text-secondary); line-height:1.7;">
                    Dünya genelinde yaklaşık <strong style="color:var(--cyan-accent);">70 milyon</strong> sağır birey yaşamaktadır.<br><br>
                    Türkiye'de ise <strong style="color:#f59e0b);">1 milyondan fazla</strong> kişi Türk İşaret Dili (TİD) kullanmaktadır.<br><br>
                    <span style="color:var(--purple-neon);">🤟</span> TİD, Türkiye'de 2005 yılında resmi olarak tanınan bir dildir.
                </div>
                <a href="vision.php" style="display:inline-flex; align-items:center; gap:0.4rem; margin-top:1rem; font-size:0.8rem; color:var(--purple-neon); text-decoration:none; font-weight:600;">
                    Amacımız hakkında daha fazla <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <!-- ── Platform İstatistikleri ── -->
            <div class="sc">
                <div class="sc-title"><i class="fas fa-chart-line"></i> Platform</div>
                <div class="stat-row"><span class="stat-lbl"><i class="fas fa-users"></i> Toplam Üye</span><span class="stat-val"><?= number_format((int)$totalUsers) ?></span></div>
                <div class="stat-row"><span class="stat-lbl"><i class="fas fa-search"></i> Yapılan Çeviri</span><span class="stat-val"><?= number_format((int)$totalSearch) ?>+</span></div>
                <div class="stat-row"><span class="stat-lbl"><i class="fas fa-tasks"></i> Çözülen Test</span><span class="stat-val"><?= number_format((int)$totalTests) ?>+</span></div>
                <div class="stat-row"><span class="stat-lbl"><i class="fas fa-language"></i> Kelime</span><span class="stat-val">2.000+</span></div>
            </div>

            <!-- ── Hızlı Erişim ── -->
            <div class="sc">
                <div class="sc-title"><i class="fas fa-bolt"></i> Hızlı Erişim</div>
                <div class="qa-grid">
                    <a href="game.php" class="qa-btn"><i class="fas fa-gamepad" style="color:#f59e0b;"></i>Oyun</a>
                    <a href="test.php" class="qa-btn"><i class="fas fa-tasks" style="color:#06b6d4;"></i>Test</a>
                    <a href="memory.php" class="qa-btn"><i class="fas fa-th" style="color:#10b981;"></i>Hafıza</a>
                    <a href="leaderboard.php" class="qa-btn"><i class="fas fa-crown" style="color:#ec4899;"></i>Sıralama</a>
                </div>
            </div>

        </aside>

        <!-- ════════════════════════════════════
             SAĞ — Çeviri Aracı
             ════════════════════════════════════ -->
        <main class="home-main">
            <div class="search-section">
                <h1>Türk İşaret Dili Çeviri</h1>
                <p>Çevirmek istediğiniz kelime veya cümleyi yazın, işaret dilindeki karşılığını görelim.</p>
                <div class="search-box">
                    <input type="text" id="wordInput"
                           placeholder="Kelime veya cümle yazın..."
                           onkeyup="showSigns()"
                           autocomplete="off">
                </div>
            </div>

            <div class="result-section">
                <h2>
                    <i class="fas fa-hands" style="color:var(--purple-neon); margin-right:0.5rem;"></i>
                    İşaret Dili Gösterimi
                </h2>
                <div id="signContainer" class="sign-container"></div>
            </div>
        </main>

    </div><!-- /home-layout -->

    <?php include 'footer.php'; ?>
    <script src="script.js"></script>
    <script>
    // ── Fotoğraf Slider ──
    let currentPhoto = 0;
    const photoSlides = document.querySelectorAll('.photo-slide');
    const photoDots   = document.querySelectorAll('.photo-dot');

    function gotoPhoto(idx) {
        photoSlides[currentPhoto].classList.remove('active');
        photoDots[currentPhoto].classList.remove('active');
        currentPhoto = idx;
        photoSlides[currentPhoto].classList.add('active');
        photoDots[currentPhoto].classList.add('active');
    }
    setInterval(() => gotoPhoto((currentPhoto + 1) % photoSlides.length), 5000);

    // ── Quote Slider ──
    let currentQ = 0;
    const qSlides = document.querySelectorAll('.quote-slide-sm');
    const qDots   = document.querySelectorAll('.qdot');

    function goQuote(idx) {
        qSlides[currentQ].classList.remove('active');
        qDots[currentQ].classList.remove('active');
        currentQ = idx;
        qSlides[currentQ].classList.add('active');
        qDots[currentQ].classList.add('active');
    }
    setInterval(() => goQuote((currentQ + 1) % qSlides.length), 6000);
    </script>
</body>
</html>
