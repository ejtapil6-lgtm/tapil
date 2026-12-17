<?php
// XAMPP defaults. Change these on web hosting.
$db = new PDO('mysql:host=localhost;dbname=portfolio_db;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf() { return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) exit('Session expired or file too large. Go back and try again.');
}
function settings($db) { return $db->query('SELECT name,value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR); }

/* Returns the saved filename, or null if no file was chosen. */
function upload($field, $allowed) {
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) throw new Exception('Upload failed. Use a file under 10 MB (and check upload_max_filesize in php.ini).');
    $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','application/pdf'=>'pdf','application/zip'=>'zip'];
    $ext = $types[(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])] ?? null;
    if (!$ext || !in_array($ext, $allowed)) throw new Exception('Allowed file types: '.implode(', ', $allowed));
    $name = bin2hex(random_bytes(10)).'.'.$ext;
    if (!move_uploaded_file($f['tmp_name'], __DIR__.'/uploads/'.$name)) throw new Exception('Could not save the file.');
    return $name;
}
