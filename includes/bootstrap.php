<?php
declare(strict_types=1);
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

const DB_HOST = 'localhost';
const DB_NAME = 'crime_report_db';
const DB_USER = 'root';
const DB_PASS = '';
const UPLOAD_DIR = __DIR__ . '/../uploads/';
const MAX_UPLOAD = 5 * 1024 * 1024;
const ALLOWED_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
const STATUSES = ['submitted' => 'Submitted', 'under_review' => 'Under review', 'investigating' => 'Investigating',
                  'resolved' => 'Resolved', 'closed' => 'Closed', 'rejected' => 'Rejected'];
const PRIORITIES = ['low', 'medium', 'high', 'critical'];
const CATEGORIES = ['Theft', 'Assault', 'Fraud / Cyber crime', 'Harassment', 'Vandalism',
                    'Missing person', 'Domestic violence', 'Other'];

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Your session token has expired. Go back, reload the page and try again.');
    }
}
function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function redirect(string $to): never { header("Location: $to"); exit; }
function require_login(array $roles = []): array {
    $u = user();
    if (!$u) redirect('login.php');
    if ($roles && !in_array($u['role'], $roles, true)) { http_response_code(403); exit('You do not have access to this page.'); }
    return $u;
}
function audit(string $action, string $details = ''): void {
    db()->prepare('INSERT INTO audit_logs(user_id,action,details,ip) VALUES(?,?,?,?)')
        ->execute([user()['id'] ?? null, $action, mb_substr($details, 0, 250), $_SERVER['REMOTE_ADDR'] ?? '']);
}
function make_ref(): string { return 'CRM-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3))); }
function badge(string $s): string { return '<span class="badge s-' . e($s) . '">' . e(STATUSES[$s] ?? $s) . '</span>'; }
function prio(string $p): string { return '<span class="prio p-' . e($p) . '">' . e(ucfirst($p)) . '</span>'; }
/** Row-level access: citizens see their own, officers see assigned + unassigned pool, admins see all. */
function scope(string $a = 'c'): array {
    $u = user();
    if ($u['role'] === 'citizen') return ["$a.citizen_id = ?", [$u['id']]];
    if ($u['role'] === 'officer') return ["($a.assigned_to = ? OR ($a.assigned_to IS NULL AND $a.station_id = ?))", [$u['id'], $u['station_id'] ?? 0]];
    return ['1=1', []];
}
function save_evidence(int $cid, array $files, int $uid): int {
    $saved = 0;
    if (empty($files['name'][0])) return 0;
    $fi = new finfo(FILEINFO_MIME_TYPE);
    foreach ($files['name'] as $i => $orig) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK || $files['size'][$i] > MAX_UPLOAD) continue;
        $mime = $fi->file($files['tmp_name'][$i]);
        if (!isset(ALLOWED_MIME[$mime])) continue;
        $stored = bin2hex(random_bytes(16)) . '.' . ALLOWED_MIME[$mime];
        if (move_uploaded_file($files['tmp_name'][$i], UPLOAD_DIR . $stored)) {
            db()->prepare('INSERT INTO evidence(complaint_id,original_name,stored_name,mime,uploaded_by) VALUES(?,?,?,?,?)')
                ->execute([$cid, mb_substr(basename($orig), 0, 200), $stored, $mime, $uid]);
            $saved++;
        }
    }
    return $saved;
}

/* ===== v2 settings ===== */
const MAIL_ENABLED = false;                 // true = send real email with PHP mail() / configured SMTP
const MAIL_FROM = 'noreply@crime-desk.local';
const SMS_API_URL = '';                     // e.g. your SMS gateway endpoint; empty = SMS off
const SMS_API_KEY = '';
const AUTO_ASSIGN = true;                   // assign new complaints to the least-loaded officer of the station
const OPEN_STATUSES = "'submitted','under_review','investigating'";

/* ===== Notifications (in-app + email + SMS) ===== */
function sms_send(string $to, string $text): void {
    $ch = curl_init(SMS_API_URL);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5,
        CURLOPT_POSTFIELDS => http_build_query(['key' => SMS_API_KEY, 'to' => $to, 'message' => $text])]);
    curl_exec($ch); curl_close($ch);
}
function notify(int $uid, string $subject, string $body, ?string $link = null): void {
    db()->prepare('INSERT INTO notifications(user_id,subject,body,link) VALUES(?,?,?,?)')->execute([$uid, $subject, mb_substr($body, 0, 500), $link]);
    $q = db()->prepare('SELECT email,phone FROM users WHERE id=?'); $q->execute([$uid]); $r = $q->fetch();
    if (!$r) return;
    if (MAIL_ENABLED && $r['email']) @mail($r['email'], $subject, $body, 'From: ' . MAIL_FROM . "\r\nContent-Type: text/plain; charset=utf-8");
    if (SMS_API_URL !== '' && $r['phone'] && function_exists('curl_init')) sms_send($r['phone'], "$subject: $body");
}
function unread_count(): int {
    if (!user()) return 0;
    $q = db()->prepare('SELECT COUNT(*) n FROM notifications WHERE user_id=? AND is_read=0'); $q->execute([user()['id']]);
    return (int)$q->fetch()['n'];
}

/* ===== Workload balancing ===== */
function auto_assign(int $cid, int $byUser): ?string {
    $c = db()->prepare('SELECT ref_no,station_id,status,citizen_id FROM complaints WHERE id=? AND assigned_to IS NULL'); $c->execute([$cid]); $c = $c->fetch();
    if (!$c || !$c['station_id']) return null;
    $q = db()->prepare("SELECT u.id,u.name FROM users u
        LEFT JOIN complaints k ON k.assigned_to=u.id AND k.status IN (" . OPEN_STATUSES . ")
        WHERE u.role='officer' AND u.active=1 AND u.station_id=? GROUP BY u.id,u.name
        ORDER BY COALESCE(SUM(CASE k.priority WHEN 'critical' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END),0), u.id LIMIT 1");
    $q->execute([$c['station_id']]); $o = $q->fetch();
    if (!$o) return null;
    $new = $c['status'] === 'submitted' ? 'under_review' : $c['status'];
    db()->prepare('UPDATE complaints SET assigned_to=?, status=? WHERE id=?')->execute([$o['id'], $new, $cid]);
    db()->prepare('INSERT INTO case_updates(complaint_id,user_id,status_to,note) VALUES(?,?,?,?)')
        ->execute([$cid, $byUser, $new, 'Auto-assigned to ' . $o['name'] . ' (lowest current workload).']);
    notify((int)$o['id'], 'New case assigned', $c['ref_no'] . ' was assigned to you.', 'complaint_view.php?id=' . $cid);
    notify((int)$c['citizen_id'], 'Officer assigned', $c['ref_no'] . ' is now under review by ' . $o['name'] . '.', 'complaint_view.php?id=' . $cid);
    return $o['name'];
}

/* ===== Two-factor login (TOTP, RFC 6238, works with Google Authenticator, Authy, etc.) ===== */
const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
function b32enc(string $d): string {
    $bits = ''; foreach (str_split($d) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $o = ''; foreach (str_split($bits, 5) as $ch) $o .= B32[bindec(str_pad($ch, 5, '0'))];
    return $o;
}
function b32dec(string $s): string {
    $bits = ''; foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s))) as $c) $bits .= str_pad(decbin(strpos(B32, $c)), 5, '0', STR_PAD_LEFT);
    $o = ''; foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $o .= chr(bindec($b));
    return $o;
}
function totp_code(string $secret, int $slice): string {
    $h = hash_hmac('sha1', pack('N*', 0, $slice), b32dec($secret), true);
    $o = ord($h[19]) & 15;
    $v = ((ord($h[$o]) & 0x7f) << 24) | ((ord($h[$o + 1]) & 0xff) << 16) | ((ord($h[$o + 2]) & 0xff) << 8) | (ord($h[$o + 3]) & 0xff);
    return str_pad((string)($v % 1000000), 6, '0', STR_PAD_LEFT);
}
function totp_verify(string $secret, string $code): bool {
    $code = preg_replace('/\D/', '', $code); $s = intdiv(time(), 30);
    for ($i = -1; $i <= 1; $i++) if (hash_equals(totp_code($secret, $s + $i), $code)) return true;
    return false;
}
