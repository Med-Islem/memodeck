<section class="narrow">
  <h1><?= e($heading) ?></h1>

  <?php if (!empty($errors)): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>

    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= e($deck['title']) ?>" required maxlength="150">

    <label for="course">Course</label>
    <input type="text" id="course" name="course" value="<?= e($deck['course']) ?>" required maxlength="100">

    <label for="description">Description (optional)</label>
    <textarea id="description" name="description" rows="4" maxlength="2000"><?= e($deck['description']) ?></textarea>

    <label class="checkbox">
      <input type="checkbox" name="is_public" value="1" <?= $deck['is_public'] ? 'checked' : '' ?>>
      <?= Auth::hasRole(Roles::TEACHER, Roles::ADMIN) ? 'Public: publish as an official deck for your students' : 'Public (visible to all logged-in users)' ?>
    </label>

    <button type="submit">Save</button>
    <a href="/decks">Cancel</a>
  </form>
</section>