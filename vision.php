<?php
session_start();
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Amacımız - İşaret Dili Çeviri</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="dark-theme">
    <?php include 'header.php'; ?>

    <main class="main-container">
        <section class="vision-section">
            <h1>Amacımız & Vizyonumuz</h1>
            <div class="vision-content">
                <div class="vision-card">
                    <i class="fas fa-hands-helping"></i>
                    <h2>İletişimi Kolaylaştırmak</h2>
                    <p>İşitme engelli bireyler ile işaret dili bilmeyenler arasındaki iletişim kopukluğunu en aza indirmeyi hedefliyoruz.</p>
                </div>
                
                <div class="vision-card">
                    <i class="fas fa-universal-access"></i>
                    <h2>Erişilebilirlik</h2>
                    <p>Herkes için ücretsiz ve kolay erişilebilir bir çeviri aracı sunarak toplumsal kapsayıcılığı artırmak istiyoruz.</p>
                </div>

                <div class="vision-card">
                    <i class="fas fa-book-open"></i>
                    <h2>Farkındalık ve Eğitim</h2>
                    <p>İşaret dilinin önemini vurgulamak ve öğrenmek isteyenler için pratik bir kaynak oluşturmayı amaçlıyoruz.</p>
                </div>
            </div>
            
            <div class="about-text">
                <h3>Biz Kimiz?</h3>
                <p>Bu proje, teknolojinin gücünü kullanarak engelleri kaldırmayı hedefleyen tutkulu bir ekip tarafından geliştirilmiştir. Türk İşaret Dili (TİD) kütüphanemizi sürekli genişleterek daha zengin bir iletişim deneyimi sunmak için çalışıyoruz.</p>
            </div>
        </section>
    </main>
    
    <style>
        .vision-section {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            text-align: center;
        }
        .vision-section h1 {
            color: #fff;
            margin-bottom: 3rem;
            font-size: 2.5rem;
        }
        .vision-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        .vision-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 2rem;
            border-radius: 12px;
            transition: transform 0.3s ease;
        }
        .vision-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.1);
        }
        .vision-card i {
            font-size: 3rem;
            color: #4CAF50;
            margin-bottom: 1.5rem;
        }
        .vision-card h2 {
            color: #fff;
            margin-bottom: 1rem;
        }
        .vision-card p {
            color: #ccc;
            line-height: 1.6;
        }
        .about-text {
            background: rgba(76, 175, 80, 0.1);
            padding: 3rem;
            border-radius: 16px;
            text-align: left;
        }
        .about-text h3 {
            color: #4CAF50;
            margin-bottom: 1rem;
            font-size: 1.8rem;
        }
        .about-text p {
            color: #eee;
            font-size: 1.1rem;
            line-height: 1.7;
        }
    </style>

    <?php include 'footer.php'; ?>
</body>
</html>
