<footer>
  <div class="footer-content">

    <!-- Brand -->
    <div class="footer-brand">
      <a href="index.php" class="footer-logo">
        <img src="images/logo.png" alt="İşaret Dili Logo">
        <span class="footer-logo-text">İşaret Dili</span>
      </a>
      <p>İşitme engelli bireylerin iletişimini kolaylaştırmak için geliştirilen premium Türk İşaret Dili öğrenme platformu.</p>
      <div class="footer-social" style="margin-top:1.2rem;">
        <a href="#" title="Facebook" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="#" title="Twitter / X" aria-label="Twitter"><i class="fab fa-x-twitter"></i></a>
        <a href="#" title="Instagram" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
        <a href="#" title="YouTube" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
      </div>
    </div>

    <!-- Quick links -->
    <div class="footer-section">
      <h4>Hızlı Bağlantılar</h4>
      <ul>
        <li><a href="index.php"><i class="fas fa-chevron-right"></i>Anasayfa</a></li>
        <li><a href="game.php"><i class="fas fa-chevron-right"></i>Oyun</a></li>
        <li><a href="test.php"><i class="fas fa-chevron-right"></i>Test</a></li>
        <li><a href="memory.php"><i class="fas fa-chevron-right"></i>Hafıza Oyunu</a></li>
        <li><a href="leaderboard.php"><i class="fas fa-chevron-right"></i>Sıralama</a></li>
        <li><a href="blog.php"><i class="fas fa-chevron-right"></i>Blog</a></li>
      </ul>
    </div>

    <!-- Support -->
    <div class="footer-section">
      <h4>Destek</h4>
      <ul>
        <li><a href="vision.php"><i class="fas fa-chevron-right"></i>Amacımız</a></li>
        <li><a href="contact.php"><i class="fas fa-chevron-right"></i>İletişim</a></li>
        <li><a href="profile.php"><i class="fas fa-chevron-right"></i>Profilim</a></li>
        <li><a href="notebook.php"><i class="fas fa-chevron-right"></i>Not Defterim</a></li>
      </ul>
    </div>

  </div><!-- /.footer-content -->

  <div class="footer-bottom">
    <p>&copy; <?php echo date('Y'); ?> İşaret Dili. Tüm hakları saklıdır.</p>
    <div class="footer-bottom-badge">
      <span class="dot"></span>
      <span>Tüm sistemler çalışıyor</span>
    </div>
  </div>

</footer>

<!-- Scroll to top -->
<button class="scroll-top-btn" id="scrollTopBtn" title="Yukarı çık" aria-label="Yukarı çık">
  <i class="fas fa-arrow-up"></i>
</button>

<script>
  // Scroll to top
  const scrollBtn = document.getElementById('scrollTopBtn');
  if (scrollBtn) {
    window.addEventListener('scroll', () => {
      scrollBtn.classList.toggle('visible', window.scrollY > 400);
    });
    scrollBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // Hamburger menu
  const hamburger = document.getElementById('hamburger');
  const mainNav   = document.getElementById('main-nav');
  if (hamburger && mainNav) {
    hamburger.addEventListener('click', () => {
      hamburger.classList.toggle('open');
      mainNav.classList.toggle('open');
    });
  }
</script>