      <div class="dest-right-col">
        <div class="dest-small-imgs">
          <div class="dest-small-img-wrap">
            <img src="<?= htmlspecialchars($d['gallery'][0]['path']) ?>" alt="<?= htmlspecialchars($d['gallery'][0]['alt_text'] ?: $d['name']) ?>" class="dest-small-img">
          </div>
          <div class="dest-small-img-wrap">
            <img src="<?= htmlspecialchars($d['gallery'][1]['path']) ?>" alt="<?= htmlspecialchars($d['gallery'][1]['alt_text'] ?: $d['name']) ?>" class="dest-small-img">
          </div>
        </div>
        <div class="dest-text-block">
          <h2 class="dest-title"><?= htmlspecialchars($d['name']) ?></h2>
          <p class="dest-subtitle"><?= htmlspecialchars($d['subtitle'] ?? '') ?></p>
          <p class="dest-para"><?= htmlspecialchars($d['description'] ?? '') ?></p>
          <div class="card-actions">
            <a href="destination.php?slug=<?= urlencode($d['slug']) ?>" class="btn-learn btn-small">View details</a>
            <button type="button" class="btn-ghost btn-ghost--dark btn-small" data-trip="<?= htmlspecialchars($d['slug']) ?>" data-name="<?= htmlspecialchars($d['name']) ?>">+ Trip</button>
          </div>
        </div>
      </div>
