<?php
require_once 'config.php';

try {
    
    $stmt = $conn->query("SELECT id FROM users LIMIT 1");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        die("No users found to assign tickets to.");
    }
    
    $userId = $user['id'];

    $tickets = [
        [
            'title' => 'Video yükleme sorunu',
            'description' => 'İşaret dili videolarımı yüklerken sürekli hata alıyorum. Formatla ilgili olabilir mi? MP4 deniyorum ama %50 de kalıyor.',
            'status' => 0
        ],
        [
            'title' => 'Şifre sıfırlama maili gelmiyor',
            'description' => 'Şifremi unuttum özelliğini denedim ama e-posta kutuma link düşmedi. Spam kutusunu da kontrol ettim. Yardımcı olur musunuz?',
            'status' => 1 
        ],
        [
            'title' => 'Mobil uyumluluk hatası',
            'description' => 'Telefondan girdiğimde menü bazen açılmıyor. iPhone 13 Safari kullanıyorum. Butona basınca tepki vermiyor.',
            'status' => 0
        ]
    ];

    $insertStmt = $conn->prepare("INSERT INTO tickets (user_id, title, description, status) VALUES (?, ?, ?, ?)");

    foreach ($tickets as $ticket) {
        $insertStmt->execute([$userId, $ticket['title'], $ticket['description'], $ticket['status']]);
        echo "Ticket created: " . $ticket['title'] . "\n";
    }

    echo "Successfully created 3 mock tickets.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
