<?php
require 'config.php';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $n = trim($_POST['name'] ?? ''); $m = trim($_POST['message'] ?? '');
    $em = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    if ($n && $m && $em) {
        $db->prepare('INSERT INTO messages (name,email,message) VALUES (?,?,?)')->execute([$n, $em, $m]);
        $notice = 'Message sent. Thank you!';
    } else $notice = 'Please enter your name, a valid email, and a message.';
}
$s = settings($db);
$resume = $s['resume'] ?? '';
$resumeIsPdf = strtolower(pathinfo($resume, PATHINFO_EXTENSION)) === 'pdf';
$all = [];
foreach ($db->query('SELECT * FROM items ORDER BY sort, id DESC') as $r) $all[$r['section']][] = $r;
$sections = ['project'=>'Projects','education'=>'Education','experience'=>'Internship and work','skill'=>'Skills & Talents','certificate'=>'Certificates and awards'];
$skillTools = $db->query('SELECT name, short_label, description FROM tools ORDER BY sort_order, id')->fetchAll();
$skillCategories = ['Technology'=>[], 'Creativity'=>[], 'Communication'=>[], 'Personal'=>[]];
foreach ($db->query('SELECT category, name, percentage FROM skills ORDER BY sort_order, id') as $skill) {
    if (isset($skillCategories[$skill['category']])) $skillCategories[$skill['category']][] = $skill;
}
function url($u) { return preg_match('~^https?://~i', (string)$u) ? e($u) : ''; }
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($s['name']) ?> | Portfolio</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700&family=Manrope:wght@400;500;600;700;800&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=23"></head><body>
<div class="ambient-bg" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
<div class="scroll-progress" aria-hidden="true"><span></span></div>
<nav><a href="#top"><?= e($s['name']) ?></a><button id="menu" type="button" aria-controls="links" aria-expanded="false">Menu</button>
<div id="links"><a href="#about">About</a><?php foreach ($sections as $k=>$label) if ($k === 'skill' || !empty($all[$k])) echo "<a href='#$k'>".e($label)."</a>"; ?><a href="#contact">Contact</a></div></nav>
<header id="top">
  <div class="hero-copy"><h1><?= e($s['name']) ?></h1><p class="lead"><?= e($s['headline']) ?></p>
  <p><?php if ($resume): ?><button class="btn" type="button" id="view-resume" aria-haspopup="dialog" aria-controls="resume-viewer">View My Resume</button> <?php endif ?><a class="btn ghost" href="#contact">Contact me</a></p></div>
  <div class="hero-orbit" aria-hidden="true"><span></span><i></i><b></b></div>
  <?php if ($s['photo']): ?><img class="profile-photo" src="uploads/<?= e($s['photo']) ?>" alt="<?= e($s['name']) ?>" fetchpriority="high"><?php endif ?>
</header>
<?php if ($resume): ?>
<dialog class="resume-viewer" id="resume-viewer" aria-labelledby="resume-viewer-title">
  <div class="resume-viewer__panel">
    <div class="resume-viewer__header">
      <div>
        <h2 class="resume-viewer__title" id="resume-viewer-title">My Resume</h2>
        <p class="resume-viewer__hint"><?= $resumeIsPdf ? 'Use the PDF viewer controls to zoom and navigate pages.' : 'Resume preview' ?></p>
      </div>
      <button class="resume-viewer__close" type="button" data-close-resume aria-label="Close resume viewer">&times;</button>
    </div>
    <?php if ($resumeIsPdf): ?>
      <iframe class="resume-viewer__document" src="about:blank" data-src="uploads/<?= e($resume) ?>#toolbar=1&amp;view=FitH" title="Resume PDF viewer"></iframe>
    <?php else: ?>
      <img class="resume-viewer__image" src="uploads/<?= e($resume) ?>" alt="<?= e($s['name']) ?> resume">
    <?php endif ?>
  </div>
</dialog>
<?php endif ?>
<main>
<section id="about"><h2>About me</h2><p class="text"><?= nl2br(e($s['about'])) ?></p></section>
<?php foreach ($sections as $k=>$label): ?>
<?php if ($k === 'skill'): ?>
<section id="skill" class="skills-section">
  <div class="skills-content">
    <h2>03 Skills &amp; Talents</h2>
    <div class="skills-tools" role="group" aria-label="Creative software">
      <?php foreach ($skillTools as $index=>$tool): $labelLength = function_exists('mb_strlen') ? mb_strlen($tool['short_label'], 'UTF-8') : strlen($tool['short_label']); ?>
      <article class="skill-tool-card" style="--card-delay:<?= $index * 80 ?>ms">
        <span class="skill-tool-card__icon<?= $labelLength > 3 ? ' skill-tool-card__icon--long' : '' ?>" aria-hidden="true"><?= e($tool['short_label']) ?></span>
        <div><h3><?= e($tool['name']) ?></h3><p><?= e($tool['description']) ?></p></div>
      </article>
      <?php endforeach ?>
    </div>
    <div class="skills-categories">
      <?php $categoryIndex = 0; ?>
      <?php foreach ($skillCategories as $categoryName=>$categorySkills): ?>
      <?php if (!$categorySkills) continue; ?>
      <article class="skill-category" style="--card-delay:<?= $categoryIndex * 90 ?>ms">
      <h3><?= e($categoryName) ?></h3>
      <?php foreach ($categorySkills as $skill): $percent = (int)$skill['percentage']; ?>
        <div class="skill-meter" data-percent="<?= $percent ?>">
          <div class="skill-meter__label"><span><?= e($skill['name']) ?></span><span class="skill-meter__value" aria-hidden="true"><?= $percent ?>%</span></div>
          <div class="skill-meter__track" role="progressbar" aria-label="<?= e($skill['name']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $percent ?>">
            <span class="skill-meter__fill" style="--skill-level:<?= $percent ?>%"></span>
          </div>
        </div>
        <?php endforeach ?>
      </article>
      <?php $categoryIndex++; ?>
      <?php endforeach ?>
    </div>
    <?php if (!empty($all['skill'])): ?>
    <div class="skills-additional">
      <p class="skills-additional__label">Additional skills</p>
      <div class="chips">
        <?php foreach ($all['skill'] as $skill): ?>
        <span><?= e($skill['title']) ?><?= !empty($skill['subtitle']) && $skill['subtitle'] !== $skill['title'] ? ' <small>'.e($skill['subtitle']).'</small>' : '' ?></span>
        <?php endforeach ?>
      </div>
    </div>
    <?php endif ?>
  </div>
</section>
<?php continue; endif ?>
<?php if (empty($all[$k])) continue; ?>
<section id="<?= $k ?>"><h2><?= $label ?></h2><div class="<?= $k==='project'?'grid':($k==='skill'?'chips':'list') ?>">
<?php foreach ($all[$k] as $i): $img = preg_match('~\.(jpg|png|webp|gif)$~', (string)$i['file']); ?>
  <?php if ($k === 'skill'): ?><span><?= e($i['title']) ?><?= $i['subtitle'] ? ' <small>'.e($i['subtitle']).'</small>' : '' ?></span>
  <?php else: ?><article>
    <?php if ($img): ?><img src="uploads/<?= e($i['file']) ?>" alt="<?= e($i['title']) ?>" loading="lazy"><?php endif ?>
    <h3><?= e($i['title']) ?></h3>
    <p class="meta"><?= e($i['subtitle']) ?><br><?= e($i['period']) ?></p>
    <p><?= nl2br(e($i['description'])) ?></p>
    <?php if ($i['tools']): ?><p><strong>Tools:</strong> <?= e($i['tools']) ?></p><?php endif ?>
    <?php if (url($i['link'])): ?><a href="<?= url($i['link']) ?>" target="_blank" rel="noopener">View online</a><?php endif ?>
    <?php if ($i['file'] && !$img): ?><a href="uploads/<?= e($i['file']) ?>" target="_blank">Open file</a><?php endif ?>
  </article><?php endif ?>
<?php endforeach ?></div></section>
<?php endforeach ?>
<section id="contact"><h2>Contact</h2>
<p><?= e($s['email']) ?><br><?= e($s['phone']) ?><br><?= e($s['location']) ?></p>
<?php if ($notice): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif ?>
<form method="post" action="#contact"><?= csrf() ?>
<label>Name<input name="name" required maxlength="100"></label>
<label>Email<input name="email" type="email" required maxlength="150"></label>
<label>Message<textarea name="message" rows="5" required></textarea></label>
<button class="btn">Send message</button></form></section>
</main>
<footer>&copy; <?= date('Y').' '.e($s['name']) ?></footer>
<script src="assets/script.js?v=14"></script></body></html>
