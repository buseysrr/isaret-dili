/* ══════════════════════════════════════════
   script.js — Ana sayfa işaret çevirisi
   Debounce + Race condition fix
   ══════════════════════════════════════════ */

let debounceTimer = null;
let currentRequest = null; // aktif fetch'i iptal için
let lastSearched = '';

// Input olayını debounce ile tetikle
function showSigns() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(doSearch, 350); // 350ms bekle
}

async function doSearch() {
    const input = document.getElementById('wordInput').value.toLowerCase().trim();
    const signContainer = document.getElementById('signContainer');

    // Aynı kelimeyi tekrar arama
    if (input === lastSearched) return;
    lastSearched = input;

    signContainer.innerHTML = '';
    if (!input) return;

    const validChars = 'abcçdefgğhıijklmnoöprsştuüvyzqwx';

    // Tek harf
    if (input.length === 1) {
        if (validChars.includes(input)) {
            const img = document.createElement('img');
            img.className = 'sign-gif letter-sign';
            img.src = `images/${input}.png`;
            img.alt = input;
            img.style.width = '180px';
            img.style.height = '180px';
            signContainer.appendChild(img);
        }
        return;
    }

    // Boşluk içeriyorsa → kelime kelime işle
    if (input.includes(' ')) {
        await handleSentence(input, signContainer, validChars);
        return;
    }

    // Tek kelime → önce API, sonra harf harf
    await handleWord(input, signContainer, validChars);
}

async function handleWord(word, container, validChars) {
    // Loading göster
    const loadingEl = document.createElement('div');
    loadingEl.className = 'loading-sign';
    loadingEl.innerHTML = '<span>Yükleniyor</span>';
    container.appendChild(loadingEl);

    try {
        const ts = Date.now();
        const response = await fetch(`get_sign.php?word=${encodeURIComponent(word)}&_=${ts}`);

        // Başka istek geldiyse bu sonucu yoksay
        if (word !== lastSearched) return;

        const data = await response.json();
        container.innerHTML = '';

        if (data.url) {
            const img = document.createElement('img');
            img.className = 'sign-gif word-sign';
            img.src = data.url;
            img.alt = word;
            img.style.maxWidth = '300px';
            img.style.borderRadius = '16px';
            container.appendChild(img);
        } else {
            // Harf harf fallback
            showLetterFallback(word, container, validChars, true);
        }
    } catch (err) {
        if (word !== lastSearched) return;
        container.innerHTML = '';
        showLetterFallback(word, container, validChars, false);
    }
}

async function handleSentence(sentence, container, validChars) {
    const words = sentence.split(' ').filter(w => w.length > 0);
    container.innerHTML = '';

    const wrapperEl = document.createElement('div');
    wrapperEl.className = 'sentence-wrapper';
    wrapperEl.style.cssText = 'display:flex; flex-wrap:wrap; justify-content:center; align-items:flex-start; gap:1.5rem; width:100%;';
    container.appendChild(wrapperEl);

    for (let i = 0; i < words.length; i++) {
        const word = words[i];

        const wordBlock = document.createElement('div');
        wordBlock.style.cssText = 'display:flex; flex-direction:column; align-items:center; gap:0.5rem;';

        // Kelime etiketi
        const label = document.createElement('span');
        label.textContent = word;
        label.style.cssText = 'font-size:0.75rem; color:var(--text-muted); font-weight:600; text-transform:uppercase; letter-spacing:1px;';

        // Loading placeholder
        const placeholder = document.createElement('div');
        placeholder.className = 'loading-sign';
        placeholder.style.cssText = 'width:120px; height:120px; display:flex; align-items:center; justify-content:center; font-size:0.7rem;';
        placeholder.textContent = '...';

        wordBlock.appendChild(label);
        wordBlock.appendChild(placeholder);
        wrapperEl.appendChild(wordBlock);

        // Kelimeler arası ok (son hariç)
        if (i < words.length - 1) {
            const arrow = document.createElement('div');
            arrow.innerHTML = '<i class="fas fa-arrow-right" style="color:var(--text-muted);font-size:1.2rem;margin-top:50px;"></i>';
            arrow.style.cssText = 'display:flex; align-items:flex-start;';
            wrapperEl.appendChild(arrow);
        }

        // Async GIF yükle
        (async (w, ph, wb) => {
            try {
                const res  = await fetch(`get_sign.php?word=${encodeURIComponent(w)}&_=${Date.now()}`);
                const data = await res.json();

                if (data.url) {
                    const img = document.createElement('img');
                    img.src   = data.url;
                    img.alt   = w;
                    img.style.cssText = 'height:140px; max-width:160px; border-radius:12px; background:#fff; object-fit:contain; border:2px solid rgba(167,139,250,0.3);';
                    wb.replaceChild(img, ph);
                } else {
                    const lf = makeLetterImages(w, validChars, 60);
                    wb.replaceChild(lf, ph);
                }
            } catch(e) {
                const lf = makeLetterImages(w, validChars, 60);
                wb.replaceChild(lf, ph);
            }
        })(word, placeholder, wordBlock);
    }
}

function showLetterFallback(word, container, validChars, showInfo) {
    if (showInfo) {
        const info = document.createElement('p');
        info.className = 'fallback-info';
        info.textContent = `"${word}" için özel işaret bulunamadı — harf harf gösteriliyor:`;
        container.appendChild(info);
    }
    const lf = makeLetterImages(word, validChars, 130);
    lf.style.justifyContent = 'center';
    container.appendChild(lf);
}

function makeLetterImages(word, validChars, size) {
    const wrap = document.createElement('div');
    wrap.style.cssText = `display:flex; flex-wrap:wrap; gap:0.5rem; justify-content:center;`;
    for (const ch of word) {
        if (validChars.includes(ch)) {
            const img = document.createElement('img');
            img.src   = `images/${ch}.png`;
            img.alt   = ch;
            img.className = 'letter-sign';
            img.style.cssText = `width:${size}px; height:${size}px; border-radius:10px; object-fit:contain; background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.12);`;
            wrap.appendChild(img);
        }
    }
    return wrap;
}
