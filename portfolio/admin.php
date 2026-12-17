<?php
require 'config.php';
$msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
$hasUser = (bool)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$local = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']);
$keys = ['name','headline','about','email','phone','location'];
$sections = ['project','education','experience','skill','certificate'];
$fields = ['title','subtitle','period','description','tools','link','sort'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'setup' && !$hasUser && $local) {
            if (strlen($_POST['password']) < 8 || !trim($_POST['username'])) throw new Exception('Enter a username and a password of at least 8 characters.');
            $db->prepare('INSERT INTO users (username,password) VALUES (?,?)')->execute([trim($_POST['username']), password_hash($_POST['password'], PASSWORD_DEFAULT)]);
            $_SESSION['msg'] = 'Account created. You can log in now.';
        } elseif ($a === 'login') {
            $q = $db->prepare('SELECT * FROM users WHERE username=?'); $q->execute([$_POST['username']]); $u = $q->fetch();
            if (!$u || !password_verify($_POST['password'], $u['password'])) { sleep(1); throw new Exception('Wrong username or password.'); }
            session_regenerate_id(true); $_SESSION['user'] = $u['id'];
        } elseif (!empty($_SESSION['user'])) {
            if ($a === 'logout') session_destroy();
            if ($a === 'profile') {
                $photo = upload('photo', ['jpg','png','webp']);
                $resume = upload('resume', ['pdf','png']);
                $q = $db->prepare('REPLACE INTO settings VALUES (?,?)');
                foreach ($keys as $k) $q->execute([$k, trim($_POST[$k] ?? '')]);
                if ($photo) $q->execute(['photo', $photo]);
                if ($resume) $q->execute(['resume', $resume]);
                $_SESSION['msg'] = 'Profile saved.';
            }
            if ($a === 'save') {
                if (!in_array($_POST['section'], $sections) || !trim($_POST['title'])) throw new Exception('Choose a section and enter a title.');
                $v = [$_POST['section']];
                foreach ($fields as $f) $v[] = trim($_POST[$f] ?? '');
                $v[7] = (int)$v[7];
                $file = upload('file', ['jpg','png','webp','gif','pdf','zip']);
                $id = (int)$_POST['id'];
                if ($id) {
                    $v[] = $id;
                    $db->prepare('UPDATE items SET section=?,title=?,subtitle=?,period=?,description=?,tools=?,link=?,sort=? WHERE id=?')->execute($v);
                } else {
                    $db->prepare('INSERT INTO items (section,title,subtitle,period,description,tools,link,sort) VALUES (?,?,?,?,?,?,?,?)')->execute($v);
                    $id = $db->lastInsertId();
                }
                if ($file) $db->prepare('UPDATE items SET file=? WHERE id=?')->execute([$file, $id]);
                $_SESSION['msg'] = 'Item saved.';
            }
            if ($a === 'delete') {
                $q = $db->prepare('SELECT file FROM items WHERE id=?'); $q->execute([(int)$_POST['id']]);
                $old = $q->fetchColumn();
                if ($old) @unlink(__DIR__.'/uploads/'.basename($old));
                $db->prepare('DELETE FROM items WHERE id=?')->execute([(int)$_POST['id']]);
                $_SESSION['msg'] = 'Item deleted.';
            }
        }
    } catch (Exception $x) { $_SESSION['msg'] = $x->getMessage(); }
    header('Location: admin.php'); exit;
}
$in = !empty($_SESSION['user']);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin panel</title><link rel="stylesheet" href="assets/style.css?v=5"></head><body class="admin"><main>
<?php if ($msg): ?><p class="notice" role="status"><?= e($msg) ?></p><?php endif ?>
<?php if (!$in): ?>
  <div class="admin-auth">
    <div class="auth-card">
      <div class="brand-mark">P</div>
      <h1><?= $hasUser ? 'Welcome back' : 'Create your admin account' ?></h1>
      <p class="subtitle"><?= $hasUser ? 'Sign in to manage your portfolio.' : 'Set up secure access for your portfolio.' ?></p>
      <?php if (!$hasUser && !$local): ?><p>Create the account on your own computer first (see README).</p><?php else: ?>
      <form method="post"><?= csrf() ?><input type="hidden" name="action" value="<?= $hasUser?'login':'setup' ?>">
        <label>Username<input name="username" required autocomplete="username" autofocus></label>
        <label>Password<input type="password" name="password" required autocomplete="<?= $hasUser?'current-password':'new-password' ?>" <?= $hasUser?'':'minlength="8"' ?>></label>
        <button class="btn"><?= $hasUser ? 'Log in' : 'Create account' ?></button>
      </form>
      <?php endif ?>
    </div>
  </div>
<?php else:
  $s = settings($db);
  $q = $db->prepare('SELECT * FROM items WHERE id=?'); $q->execute([(int)($_GET['edit'] ?? 0)]); $ed = $q->fetch() ?: []; ?>
  <header class="admin-header">
    <h1>Admin panel</h1>
    <div class="admin-header-actions">
      <a class="btn ghost" href="admin_skills.php">Skills</a>
      <a class="btn ghost" href="index.php" target="_blank" rel="noopener">View portfolio</a>
      <form method="post"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="btn ghost">Log out</button></form>
    </div>
  </header>
  <div class="admin-grid">
    <div>
      <section class="admin-panel">
        <h2><?= $ed ? 'Edit item' : 'Add project or information' ?></h2>
        <form method="post" enctype="multipart/form-data"><?= csrf() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($ed['id'] ?? 0) ?>">
          <div class="form-grid">
            <label class="wide">Section<select name="section"><?php foreach ($sections as $x) echo '<option'.(($ed['section']??'')===$x?' selected':'').">$x</option>"; ?></select></label>
            <?php foreach (['title'=>'Title','subtitle'=>'Subtitle','period'=>'Date or period','tools'=>'Tools used','link'=>'Link (https://...)','sort'=>'Order (lower shows first)'] as $k=>$l): ?>
              <label><?= $l ?><input name="<?= $k ?>" value="<?= e($ed[$k] ?? '') ?>" <?= $k==='title'?'required':'' ?> <?= $k==='link'?'type="url" placeholder="https://"':'' ?>></label><?php endforeach ?>
            <label class="wide">Description<textarea name="description" rows="4"><?= e($ed['description'] ?? '') ?></textarea></label>
            <label class="wide">Picture or file (JPG, PNG, WEBP, GIF, PDF, ZIP)<input type="file" name="file"></label>
          </div>
          <button class="btn">Save item</button> <?php if ($ed): ?><a class="btn ghost" href="admin.php">Cancel</a><?php endif ?>
        </form>
      </section>

      <section class="admin-panel" style="margin-top:1.25rem">
        <h2>Your items</h2>
        <?php foreach ($db->query('SELECT * FROM items ORDER BY section, sort, id DESC') as $i): ?>
          <div class="row"><span><strong><?= e($i['title']) ?></strong><small><?= e(ucfirst($i['section'])) ?> · Order <?= e($i['sort']) ?></small></span>
          <div class="item-actions"><a href="?edit=<?= $i['id'] ?>">Edit</a>
          <form method="post" data-confirm="Delete this item?"><?= csrf() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $i['id'] ?>"><button class="btn ghost">Delete</button></form></div></div>
        <?php endforeach ?>
      </section>
    </div>

    <aside>
      <section class="admin-panel">
        <h2>Profile</h2>
        <form method="post" enctype="multipart/form-data"><?= csrf() ?><input type="hidden" name="action" value="profile">
          <?php foreach ($keys as $k): ?><label><?= ucfirst($k) ?><?php if ($k==='about'): ?><textarea name="about" rows="5"><?= e($s[$k]) ?></textarea><?php else: ?><input name="<?= $k ?>" value="<?= e($s[$k]) ?>" <?= $k==='email'?'type="email"':'' ?>><?php endif ?></label><?php endforeach ?>
          <label>Photo<input type="file" name="photo" accept="image/*"></label><label>Resume (PDF or PNG)<input type="file" name="resume" accept=".pdf,.png"></label>
          <button class="btn">Save profile</button>
        </form>
      </section>
      <section class="admin-panel" style="margin-top:1.25rem">
        <h2>Messages</h2>
        <?php foreach ($db->query('SELECT * FROM messages ORDER BY id DESC') as $m): ?>
          <article class="message-card"><strong><?= e($m['name']) ?></strong><small><?= e($m['email']) ?> · <?= e($m['created']) ?></small><p><?= nl2br(e($m['message'])) ?></p></article>
        <?php endforeach ?>
      </section>
    </aside>
  </div>
<?php endif ?>
</main><script src="assets/script.js"></script></body></html>
