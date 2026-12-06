</main>
<footer class="site-footer">
  <p>MemoDeck · Mohamed Islem</p>
</footer>
<script src="/js/app.js" defer></script>
<script src="/js/validate.js" defer></script>
<?php foreach ($scripts ?? [] as $script): ?>
  <script src="/js/<?= e($script) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>