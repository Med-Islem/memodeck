<section class="narrow">
  <h1>Log in</h1>

  <?php if (!empty($errors)): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" action="/login">
    <?= csrf_field() ?>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>"
           required autocomplete="email">

    <label for="password">Password</label>
    <input type="password" id="password" name="password"
           required autocomplete="current-password">

    <button type="submit">Log in</button>
  </form>

  <p>No account yet? <a href="/register">Register</a></p>
</section>