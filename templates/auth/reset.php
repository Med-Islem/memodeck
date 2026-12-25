<section class="narrow auth" data-enter>
  <?php if (!$valid): ?>
    <h1>This link is no longer valid</h1>
    <p class="lead">Reset links work once and expire after <?= e(Tokens::RESET_MINUTES) ?> minutes. Ask for a new one and use the latest email.</p>
    <p class="actions"><a class="button" href="/forgot-password">Send me a new link</a></p>
  <?php else: ?>
    <h1>Choose a new password</h1>
    <p class="lead">At least 8 characters.</p>

    <?php if (!empty($errors)): ?>
      <ul class="errors" role="alert">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form method="post" action="/reset-password" id="reset-form">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">

      <label for="password">New password</label>
      <input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" autofocus>

      <label for="password_confirm">Confirm new password</label>
      <input type="password" id="password_confirm" name="password_confirm" required minlength="8" maxlength="72" autocomplete="new-password">

      <button type="submit">Save the new password</button>
    </form>
  <?php endif; ?>
</section>
