<section>
  <h1>Admin</h1>
  <?php require __DIR__ . '/_tabs.php'; ?>

  <p class="lead">Choose what each user is allowed to do. You cannot change your own role, so the site always keeps an admin.</p>

  <div class="table-wrap">
    <table class="card-table">
      <caption class="sr-only">All users and their roles</caption>
      <thead>
        <tr>
          <th scope="col">Name</th>
          <th scope="col">Email</th>
          <th scope="col">Role</th>
          <th scope="col" class="num">Decks</th>
          <th scope="col" class="num">Joined</th>
          <th scope="col">Change role</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <?= e($u['name']) ?>
              <?php if ((int)$u['id'] === $meId): ?><span class="badge">You</span><?php endif; ?>
            </td>
            <td><?= e($u['email']) ?></td>
            <td><span class="badge<?= $u['role'] === 'admin' ? ' badge-official' : '' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
            <td class="num"><?= e($u['deck_count']) ?></td>
            <td class="num"><?= e(substr((string)$u['created_at'], 0, 10)) ?></td>
            <td>
              <?php if ((int)$u['id'] === $meId): ?>
                <span class="meta">Not available for yourself</span>
              <?php else: ?>
                <form method="post" action="/admin/users/role" class="role-form"
                      data-confirm="Change the role of <?= e($u['name']) ?>?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= e($u['id']) ?>">
                  <label class="sr-only" for="role-<?= e($u['id']) ?>">Role for <?= e($u['name']) ?></label>
                  <select id="role-<?= e($u['id']) ?>" name="role">
                    <?php foreach (Roles::ALL as $r): ?>
                      <option value="<?= e($r) ?>"<?= $r === $u['role'] ? ' selected' : '' ?>><?= e(ucfirst($r)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="secondary">Save</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p class="meta">Student: studies and creates decks. Teacher: also sees class statistics and publishes official decks. Admin: also manages roles and moderates decks.</p>
</section>
