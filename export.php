<?php
require_once 'includes/bootstrap.php';
require_login(['officer', 'admin']);
[$w, $p] = scope();
$q = db()->prepare("SELECT c.ref_no,c.title,c.category,c.priority,c.status,c.location,c.incident_date,c.created_at,ci.name citizen,o.name officer
                    FROM complaints c JOIN users ci ON ci.id=c.citizen_id LEFT JOIN users o ON o.id=c.assigned_to WHERE $w ORDER BY c.created_at DESC");
$q->execute($p);
audit('csv_export');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="complaints_' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Reference', 'Title', 'Category', 'Priority', 'Status', 'Location', 'Incident date', 'Filed at', 'Citizen', 'Officer']);
$safe = fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; // block CSV formula injection
while ($r = $q->fetch()) fputcsv($out, array_map($safe, array_values($r)));
