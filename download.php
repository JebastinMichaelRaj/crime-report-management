<?php
require_once 'includes/bootstrap.php';
require_login();
[$w, $p] = scope();
$q = db()->prepare("SELECT e.* FROM evidence e JOIN complaints c ON c.id=e.complaint_id WHERE e.id=? AND $w");
$q->execute(array_merge([(int)($_GET['id'] ?? 0)], $p));
$f = $q->fetch();
$path = $f ? UPLOAD_DIR . $f['stored_name'] : '';
if (!$f || !is_file($path)) { http_response_code(404); exit('File not found.'); }
audit('evidence_download', $f['original_name']);
header('Content-Type: ' . $f['mime']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="' . rawurlencode($f['original_name']) . '"');
readfile($path);
