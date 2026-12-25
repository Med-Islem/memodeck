<section class="narrow auth" data-enter>
  <?php if ($sent): ?>
    <h1>Check your inbox</h1>
    <p class="lead">If an account exists for <strong><?= e($email) ?></strong>, we have sent a link to choose a new password. It works for <?= e(Tokens::RESET_MINUTES) ?> minutes.</p>
    <p class="meta">Nothing arrived? Look in your spam folder, or try again in a few minutes.</p>
    <p class="actions"><a class="button" href="/login">Back to log in</a></p>
  <?php else: ?>
    <h1>Forgot your password?</h1>
    <p class="lead">Enter your email and we will send you a link to choose a new one.</p>

    <?php if (!empty($errors)): ?>
      <ul class="errors" role="alert">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form method="post" action="/forgot-password">
      <?= csrf_field() ?>

      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="255" autocomplete="email" autofocus>

      <button type="submit">Send the link</button>
    </form>

    <p class="switch">Remembered it? <a href="/login">Log in</a></p>
  <?php endif; ?>
</section>
