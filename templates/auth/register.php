<section class="narrow">
  <h1>Create your account</h1>

  <?php if (!empty($errors)): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" action="/register" id="register-form">
    <?= csrf_field() ?>

    <label for="name">Name</label>
    <input type="text" id="name" name="name" value="<?= e($old['name']) ?>"
           required maxlength="100" autocomplete="name">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>"
           required maxlength="255" autocomplete="email">

    <label for="password">Password (8 characters minimum)</label>
    <input type="password" id="password" name="password"
           required minlength="8" maxlength="72" autocomplete="new-password">

    <label for="password_confirm">Confirm password</label>
    <input type="password" id="password_confirm" name="password_confirm"
           required minlength="8" maxlength="72" autocomplete="new-password">

    <button type="submit">Register</button>
  </form>

  <p>Already have an account? <a href="/login">Log in</a></p>
</section>