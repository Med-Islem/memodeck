<section class="narrow">
  <h1>Your profile</h1>
  <p class="meta"><?= e($user['email']) ?> · role: <?= e($user['role']) ?></p>

  <?php if (!empty($errors)): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" action="/profile" id="profile-form">
    <?= csrf_field() ?>

    <label for="name">Name</label>
    <input type="text" id="name" name="name" value="<?= e($name) ?>" required maxlength="100">

    <h2>Change password (optional)</h2>

    <label for="current_password">Current password</label>
    <input type="password" id="current_password" name="current_password" autocomplete="current-password">

    <label for="new_password">New password (8 characters minimum)</label>
    <input type="password" id="new_password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password">

    <label for="new_password_confirm">Confirm new password</label>
    <input type="password" id="new_password_confirm" name="new_password_confirm" minlength="8" maxlength="72" autocomplete="new-password">

    <button type="submit">Save</button>
  </form>
</section>