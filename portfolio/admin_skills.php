<?php
require 'config.php';

if (empty($_SESSION['user'])) {
    header('Location: admin.php');
    exit;
}

$categories = ['Technology', 'Creativity', 'Communication', 'Personal'];

function skill_admin_text($field, $label, $maximum, $required = false) {
    $value = $_POST[$field] ?? '';
    if (!is_string($value)) throw new InvalidArgumentException('Invalid '.$label.'.');
    $value = trim($value);
    $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    if ($required && $value === '') throw new InvalidArgumentException($label.' is required.');
    if ($length > $maximum) throw new InvalidArgumentException($label.' must be '.$maximum.' characters or fewer.');
    return $value;
}

function skill_admin_integer($field, $label, $minimum, $maximum) {
    $value = filter_var($_POST[$field] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < $minimum || $value > $maximum) {
        throw new InvalidArgumentException($label.' must be between '.$minimum.' and '.$maximum.'.');
    }
    return $value;
}

function skill_admin_id($field) {
    return skill_admin_integer($field, 'Item ID', 0, PHP_INT_MAX);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $anchor = in_array($action, ['save_skill', 'delete_skill'], true) ? '#skills' : '#tools';

    try {
        if ($action === 'save_tool') {
            $id = skill_admin_id('id');
            $name = skill_admin_text('name', 'Tool name', 100, true);
            $shortLabel = skill_admin_text('short_label', 'Short label', 20, true);
            $description = skill_admin_text('description', 'Description', 255);
            $sortOrder = skill_admin_integer('sort_order', 'Sort order', 0, 2147483647);

            if ($id > 0) {
                $statement = $db->prepare('UPDATE tools SET name=?, short_label=?, description=?, sort_order=? WHERE id=?');
                $statement->execute([$name, $shortLabel, $description, $sortOrder, $id]);
                if ($statement->rowCount() === 0) {
                    $check = $db->prepare('SELECT COUNT(*) FROM tools WHERE id=?');
                    $check->execute([$id]);
                    if (!(int)$check->fetchColumn()) throw new InvalidArgumentException('Tool not found.');
                }
                $_SESSION['skills_msg'] = ['type'=>'success', 'text'=>'Tool updated.'];
            } else {
                $statement = $db->prepare('INSERT INTO tools (name, short_label, description, sort_order) VALUES (?,?,?,?)');
                $statement->execute([$name, $shortLabel, $description, $sortOrder]);
                $_SESSION['skills_msg'] = ['type'=>'success', 'text'=>'Tool added.'];
            }
        } elseif ($action === 'delete_tool') {
            $id = skill_admin_integer('id', 'Item ID', 1, PHP_INT_MAX);
            $statement = $db->prepare('DELETE FROM tools WHERE id=?');
            $statement->execute([$id]);
            if (!$statement->rowCount()) throw new InvalidArgumentException('Tool not found.');
            $_SESSION['skills_msg'] = ['type'=>'success', 'text'=>'Tool deleted.'];
        } elseif ($action === 'save_skill') {
            $id = skill_admin_id('id');
            $category = skill_admin_text('category', 'Category', 30, true);
            if (!in_array($category, $categories, true)) throw new InvalidArgumentException('Choose a valid skill category.');
            $name = skill_admin_text('name', 'Skill name', 150, true);
            $percentage = skill_admin_integer('percentage', 'Percentage', 0, 100);
            $sortOrder = skill_admin_integer('sort_order', 'Sort order', 0, 2147483647);

            if ($id > 0) {
                $statement = $db->prepare('UPDATE skills SET category=?, name=?, percentage=?, sort_order=? WHERE id=?');
                $statement->execute([$category, $name, $percentage, $sortOrder, $id]);
                if ($statement->rowCount() === 0) {
                    $check = $db->prepare('SELECT COUNT(*) FROM skills WHERE id=?');
                    $check->execute([$id]);
                    if (!(int)$check->fetchColumn()) throw new InvalidArgumentException('Skill not found.');
                }
                $_SESSION['skills_msg'] = ['type'=>'success', 'text'=>'Skill updated.'];
            } else {
                $statement = $db->prepare('INSERT INTO skills (category, name, percentage, sort_order) VALUES (?,?,?,?)');
                $statement->execute([$category, $name, $percentage, $sortOrder]);
                $_SESSION['skills_msg'] = ['type'=>'success', 'text'=>'Skill added.'];
            }
        } elseif ($action === 'delete_skill') {
            $id = skill_admin_integer('id', 'Item ID', 1, PHP_INT_MAX);
            $statement = $db->prepare('DELETE FROM skills WHERE id=?');
            $statement->execute([$id]);
            if (!$statement->rowCount()) throw new InvalidArgumentException('Skill not found.');
            $_SESSION['skills_msg'] = ['type'=>'success', 'text'=>'Skill deleted.'];
        } else {
            throw new InvalidArgumentException('Invalid action.');
        }
    } catch (InvalidArgumentException $exception) {
        $_SESSION['skills_msg'] = ['type'=>'error', 'text'=>$exception->getMessage()];
    } catch (PDOException $exception) {
        error_log('Skills admin database error: '.$exception->getMessage());
        $_SESSION['skills_msg'] = ['type'=>'error', 'text'=>'The database could not complete that action. Please try again.'];
    }

    header('Location: admin_skills.php'.$anchor);
    exit;
}

$message = $_SESSION['skills_msg'] ?? null;
unset($_SESSION['skills_msg']);

$toolEditing = null;
if (isset($_GET['edit_tool'])) {
    $editId = filter_var($_GET['edit_tool'], FILTER_VALIDATE_INT);
    if ($editId === false || $editId < 1) {
        $_SESSION['skills_msg'] = ['type'=>'error', 'text'=>'Invalid tool ID.'];
        header('Location: admin_skills.php#tools');
        exit;
    }
    $statement = $db->prepare('SELECT * FROM tools WHERE id=?');
    $statement->execute([$editId]);
    $toolEditing = $statement->fetch();
    if (!$toolEditing) {
        $_SESSION['skills_msg'] = ['type'=>'error', 'text'=>'Tool not found.'];
        header('Location: admin_skills.php#tools');
        exit;
    }
}

$skillEditing = null;
if (isset($_GET['edit_skill'])) {
    $editId = filter_var($_GET['edit_skill'], FILTER_VALIDATE_INT);
    if ($editId === false || $editId < 1) {
        $_SESSION['skills_msg'] = ['type'=>'error', 'text'=>'Invalid skill ID.'];
        header('Location: admin_skills.php#skills');
        exit;
    }
    $statement = $db->prepare('SELECT * FROM skills WHERE id=?');
    $statement->execute([$editId]);
    $skillEditing = $statement->fetch();
    if (!$skillEditing) {
        $_SESSION['skills_msg'] = ['type'=>'error', 'text'=>'Skill not found.'];
        header('Location: admin_skills.php#skills');
        exit;
    }
}

$tools = $db->query('SELECT * FROM tools ORDER BY sort_order, id')->fetchAll();
$skillsByCategory = array_fill_keys($categories, []);
foreach ($db->query('SELECT * FROM skills ORDER BY sort_order, id') as $skill) {
    if (isset($skillsByCategory[$skill['category']])) $skillsByCategory[$skill['category']][] = $skill;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage Skills | Admin panel</title>
  <link rel="stylesheet" href="assets/style.css?v=5">
</head>
<body class="admin">
<main>
  <header class="admin-header">
    <h1>Skills</h1>
    <div class="admin-header-actions">
      <a class="btn ghost" href="admin.php">Admin panel</a>
      <a class="btn ghost" href="index.php#skill" target="_blank" rel="noopener">View portfolio</a>
      <form method="post" action="admin.php"><?= csrf() ?><input type="hidden" name="action" value="logout"><button class="btn ghost">Log out</button></form>
    </div>
  </header>

  <?php if ($message): ?>
    <p class="notice notice--<?= e($message['type']) ?>" role="<?= $message['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($message['text']) ?></p>
  <?php endif ?>

  <nav class="skills-admin-menu" aria-label="Skills management">
    <a href="#tools">Tools</a>
    <a href="#skills">Skills by category</a>
  </nav>

  <div class="skills-admin-grid">
    <section class="admin-panel" id="tools">
      <h2><?= $toolEditing ? 'Edit tool' : 'Add a tool' ?></h2>
      <form method="post" action="admin_skills.php#tools">
        <?= csrf() ?>
        <input type="hidden" name="action" value="save_tool">
        <input type="hidden" name="id" value="<?= e($toolEditing['id'] ?? 0) ?>">
        <div class="form-grid">
          <label>Name<input name="name" maxlength="100" required value="<?= e($toolEditing['name'] ?? '') ?>"></label>
          <label>Short label<input name="short_label" maxlength="20" required value="<?= e($toolEditing['short_label'] ?? '') ?>" placeholder="e.g. Ps"></label>
          <label class="wide">Description<textarea name="description" rows="2" maxlength="255"><?= e($toolEditing['description'] ?? '') ?></textarea></label>
          <label>Sort order<input type="number" name="sort_order" min="0" step="1" required value="<?= e($toolEditing['sort_order'] ?? 0) ?>"></label>
        </div>
        <button class="btn"><?= $toolEditing ? 'Save tool' : 'Add tool' ?></button>
        <?php if ($toolEditing): ?> <a class="btn ghost" href="admin_skills.php#tools">Cancel edit</a><?php endif ?>
      </form>

      <h3 class="skills-admin-subheading">Tools</h3>
      <?php if (!$tools): ?><p class="skills-admin-empty">No tools have been added yet.</p><?php endif ?>
      <?php foreach ($tools as $tool): ?>
        <div class="row">
          <span><strong><?= e($tool['name']) ?></strong><small><?= e($tool['short_label']) ?> · <?= e($tool['description']) ?> · Order <?= (int)$tool['sort_order'] ?></small></span>
          <div class="item-actions">
            <a href="admin_skills.php?edit_tool=<?= (int)$tool['id'] ?>#tools">Edit</a>
            <form method="post" action="admin_skills.php#tools" data-confirm="Delete this tool?">
              <?= csrf() ?><input type="hidden" name="action" value="delete_tool"><input type="hidden" name="id" value="<?= (int)$tool['id'] ?>">
              <button class="btn ghost" type="submit">Delete</button>
            </form>
          </div>
        </div>
      <?php endforeach ?>
    </section>

    <section class="admin-panel" id="skills">
      <h2><?= $skillEditing ? 'Edit skill' : 'Add a skill' ?></h2>
      <form method="post" action="admin_skills.php#skills">
        <?= csrf() ?>
        <input type="hidden" name="action" value="save_skill">
        <input type="hidden" name="id" value="<?= e($skillEditing['id'] ?? 0) ?>">
        <div class="form-grid">
          <label>Category
            <select name="category" required>
              <?php foreach ($categories as $category): ?>
                <option value="<?= e($category) ?>" <?= ($skillEditing['category'] ?? 'Technology') === $category ? 'selected' : '' ?>><?= e($category) ?></option>
              <?php endforeach ?>
            </select>
          </label>
          <label>Skill name<input name="name" maxlength="150" required value="<?= e($skillEditing['name'] ?? '') ?>"></label>
          <div class="percentage-control wide" data-percentage-control>
            <label for="skill-percentage-slider">Percentage</label>
            <div class="percentage-control__inputs">
              <input id="skill-percentage-slider" type="range" min="0" max="100" step="1" value="<?= (int)($skillEditing['percentage'] ?? 50) ?>" data-percentage-slider aria-label="Percentage slider">
              <input id="skill-percentage-number" type="number" name="percentage" min="0" max="100" step="1" required value="<?= e($skillEditing['percentage'] ?? 50) ?>" aria-label="Percentage value">
            </div>
          </div>
          <label>Sort order<input type="number" name="sort_order" min="0" step="1" required value="<?= e($skillEditing['sort_order'] ?? 0) ?>"></label>
        </div>
        <button class="btn"><?= $skillEditing ? 'Save skill' : 'Add skill' ?></button>
        <?php if ($skillEditing): ?> <a class="btn ghost" href="admin_skills.php#skills">Cancel edit</a><?php endif ?>
      </form>

      <h3 class="skills-admin-subheading">Skills by category</h3>
      <?php foreach ($skillsByCategory as $category=>$categorySkills): ?>
        <div class="skill-admin-group">
          <h3><?= e($category) ?></h3>
          <?php if (!$categorySkills): ?><p class="skills-admin-empty">No skills in this category yet.</p><?php endif ?>
          <?php foreach ($categorySkills as $skill): ?>
            <div class="row">
              <span><strong><?= e($skill['name']) ?></strong><small><?= (int)$skill['percentage'] ?>% · Order <?= (int)$skill['sort_order'] ?></small></span>
              <div class="item-actions">
                <a href="admin_skills.php?edit_skill=<?= (int)$skill['id'] ?>#skills">Edit</a>
                <form method="post" action="admin_skills.php#skills" data-confirm="Delete this skill?">
                  <?= csrf() ?><input type="hidden" name="action" value="delete_skill"><input type="hidden" name="id" value="<?= (int)$skill['id'] ?>">
                  <button class="btn ghost" type="submit">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach ?>
        </div>
      <?php endforeach ?>
    </section>
  </div>
</main>
<script src="assets/script.js?v=14"></script>
</body>
</html>
