<section class="narrow auth" data-enter>
  <h1>Welcome back</h1>
  <p class="lead">Your next cards are waiting.</p>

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
    <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">

    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <p class="field-help"><a href="/forgot-password">Forgot your password?</a></p>

    <button type="submit">Log in</button>
  </form>

  <p class="switch">No account yet? <a href="/register">Create one</a></p>
</section>
