</main>
<footer class="site-footer">
  <div class="inner">
    <img src="/img/logo-mark.svg" alt="" width="26" height="26">
    <p>MemoDeck · iTeam University</p>
    <p class="push">Spaced repetition with the SM-2 algorithm.</p>
  </div>
</footer>
<script src="/js/app.js" defer></script>
<script src="/js/ambience.js" defer></script>
<script src="/js/validate.js" defer></script>
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="/js/<?= e($script) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
