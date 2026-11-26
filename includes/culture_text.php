      <div class="dest-right-col">
        <div class="dest-small-imgs">
          <?php foreach ($it['small'] as $small): ?>
          <div class="dest-small-img-wrap">
            <img src="<?= $folder . $small[0] ?>" alt="<?= htmlspecialchars($small[1]) ?>" class="dest-small-img">
          </div>
          <?php endforeach; ?>
        </div>
        <div class="dest-text-block">
          <h2 class="dest-title"><?= htmlspecialchars($it['title']) ?></h2>
          <p class="dest-subtitle"><?= htmlspecialchars($it['subtitle']) ?></p>
          <p class="dest-para"><?= htmlspecialchars($it['text']) ?></p>
          <p class="culture-where"><strong>Where:</strong> <?= htmlspecialchars($it['where']) ?><br><strong>When:</strong> <?= htmlspecialchars($it['when']) ?></p>
        </div>
      </div>
