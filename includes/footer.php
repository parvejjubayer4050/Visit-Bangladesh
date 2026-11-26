  <footer class="footer">
    <div class="footer-inner">

      <div class="footer-brand">
        <span class="footer-logo-text">VisitBangladesh</span>
        <p class="footer-tagline">The Land Of Natural Beauties</p>
      </div>

      <div class="footer-links-col">
        <h4 class="footer-col-title">DESTINATIONS</h4>
        <ul>
          <li><a href="<?= $root ?>destinations.php">Cox's Bazar</a></li>
          <li><a href="<?= $root ?>destinations.php">Sundarbans</a></li>
          <li><a href="<?= $root ?>destinations.php">Sajek Valley</a></li>
          <li><a href="<?= $root ?>destinations.php">Sylhet</a></li>
        </ul>
      </div>

      <div class="footer-links-col">
        <h4 class="footer-col-title">Plan Your Trip</h4>
        <ul>
          <li><a href="<?= $root ?>planyourtrip.php">Best Time To Visit</a></li>
          <li><a href="<?= $root ?>planyourtrip.php">How to Get Here</a></li>
          <li><a href="<?= $root ?>planyourtrip.php">Getting-Around</a></li>
          <li><a href="<?= $root ?>planyourtrip.php">Travel Tips</a></li>
        </ul>
      </div>
      <div class="footer-links-col">
        <h4 class="footer-col-title">Culture & Cuisine</h4>
        <ul>
          <li><a href="<?= $root ?>culture.php">Pohela Boishakh</a></li>
          <li><a href="<?= $root ?>culture.php">Jamdani Saree</a></li>
          <li><a href="<?= $root ?>culture.php">Baul Music</a></li>
          <li><a href="<?= $root ?>culture.php">Eid Festival Boishakh</a></li>
          <li><a href="<?= $root ?>culture.php">National Dish</a></li>
        </ul>
      </div>

      <div class="footer-links-col">
        <h4 class="footer-col-title">Contact Us</h4>
        <ul>
          <li><a href="mailto:parvejahmed4050@gmail.com">E-mail</a></li>
          <li><a href="callto:+8201021329351">+82 010 2132 9351</a></li>
          <li><a href="https://youtu.be/QNUSIOMb6vI?si=JLqSLyeyXL4r9KOn" target="_blank" rel="noopener">Youtube</a></li>
          <li><a href="https://www.facebook.com/explorebangla.com.bd" target="_blank" rel="noopener">Facebook</a></li>
          <li><a href="https://www.facebook.com/explorebangla.com.bd" target="_blank" rel="noopener">Instagram</a></li>
        </ul>
      </div>

    </div>

  </footer>

  <script src="<?= $root ?>assets/js/main.js"></script>
  <?php foreach ($pageJs ?? [] as $js): ?>
  <script src="<?= $root ?>assets/js/<?= $js ?>"></script>
  <?php endforeach; ?>
</body>
</html>
