<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();
require_once 'config.php';

$word = isset($_GET['word']) ? strtolower(trim($_GET['word'])) : '';

if (empty($word)) {
    echo json_encode(['error' => 'Kelime belirtilmedi']);
    exit;
}

// Arama geçmişini kaydet (sadece tek kelime aramalarında, tekrarı önle)
if (isset($_SESSION['user_id']) && strlen($word) <= 50) {
    try {
        // Son 1 dakika içinde aynı kelime aranmışsa tekrar kaydetme
        $chk = $conn->prepare("SELECT id FROM search_history WHERE user_id = ? AND word = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)");
        $chk->execute([$_SESSION['user_id'], $word]);
        if ($chk->rowCount() === 0) {
            $ins = $conn->prepare("INSERT INTO search_history (user_id, word) VALUES (?, ?)");
            $ins->execute([$_SESSION['user_id'], $word]);
        }
    } catch(Exception $e) {
        // Sessizce geç, ana işlevi engelleme
    }
}

$url = 'https://isaretce.com/?s=' . urlencode($word);

try {
    $context = stream_context_create([
        'http' => [
            'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36\r\n" .
                       "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8\r\n" .
                       "Accept-Language: tr-TR,tr;q=0.8,en-US;q=0.5,en;q=0.3\r\n"
        ]
    ]);
    
    $html = file_get_contents($url, false, $context);
    
    if ($html === false) {
        echo json_encode(['error' => 'Sayfa yüklenemedi']);
        exit;
    }

    if (preg_match('/<div[^>]*class="[^"]*video-container[^"]*"[^>]*>(.*?)<\/div>/si', $html, $container)) {
        if (preg_match('/src=["\'](https?:\/\/[^"\']+\.gif)["\']/i', $container[1], $matches)) {
            $gifUrl = $matches[1];
            
            if (filter_var($gifUrl, FILTER_VALIDATE_URL)) {
                echo json_encode(['url' => $gifUrl]);
                exit;
            }
        }
    }
    
    if (preg_match_all('/<img[^>]*src=["\'](https?:\/\/[^"\']+\.gif)["\']/i', $html, $matches)) {
        foreach ($matches[1] as $gifUrl) {
            if (stripos($gifUrl, $word) !== false || stripos($gifUrl, 'isaretce.com') !== false) {
                echo json_encode(['url' => $gifUrl]);
                exit;
            }
        }
    }

    echo json_encode(['error' => 'GIF bulunamadı']);
} catch (Exception $e) {
    error_log('İşaret Dili GIF Hatası: ' . $e->getMessage());
    echo json_encode(['error' => 'Bir hata oluştu. Lütfen daha sonra tekrar deneyin.']);
}
?>