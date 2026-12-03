<?php
require_once 'includes/bootstrap.php';
require_once 'includes/pdf.php';
$u = require_login(); $staff = $u['role'] !== 'citizen';
[$w, $p] = scope();
$q = db()->prepare("SELECT c.*, ci.name citizen, ci.email citizen_email, o.name officer, st.name station FROM complaints c
    JOIN users ci ON ci.id=c.citizen_id LEFT JOIN users o ON o.id=c.assigned_to LEFT JOIN stations st ON st.id=c.station_id WHERE c.id=? AND $w");
$q->execute(array_merge([(int)($_GET['id'] ?? 0)], $p)); $c = $q->fetch();
if (!$c) { http_response_code(404); exit('Complaint not found, or you do not have access to it.'); }
$t = db()->prepare('SELECT cu.*, us.name FROM case_updates cu JOIN users us ON us.id=cu.user_id WHERE cu.complaint_id=? ' . ($staff ? '' : 'AND cu.is_internal=0 ') . 'ORDER BY cu.created_at, cu.id');
$t->execute([$c['id']]); $tl = $t->fetchAll();
$ev = db()->prepare('SELECT original_name FROM evidence WHERE complaint_id=?'); $ev->execute([$c['id']]); $ev = $ev->fetchAll();

$pdf = new SimplePdf();
$pdf->text('CASE REPORT', 20, true); $pdf->text('Crime Report Management System', 10); $pdf->rule();
$pdf->text($c['title'], 14, true);
foreach ([['Reference', $c['ref_no']], ['Status', STATUSES[$c['status']]], ['Priority', ucfirst($c['priority'])], ['Category', $c['category']],
          ['Police station', $c['station'] ?? 'Not set'], ['Assigned officer', $c['officer'] ?? 'Not assigned'], ['Incident date', $c['incident_date']],
          ['Location', $c['location'] . ($c['latitude'] ? " ({$c['latitude']}, {$c['longitude']})" : '')], ['Filed on', $c['created_at']],
          ['Complainant', $c['citizen'] . ($staff ? ' <' . $c['citizen_email'] . '>' : '')]] as [$k, $v]) $pdf->text("$k: $v", 10);
$pdf->gap(); $pdf->text('Description', 12, true); $pdf->text($c['description'], 10);
$pdf->gap(); $pdf->text('Evidence files', 12, true);
foreach ($ev ?: [['original_name' => 'None attached']] as $f) $pdf->text('- ' . $f['original_name'], 10);
$pdf->gap(); $pdf->text('Investigation timeline', 12, true); $pdf->rule();
foreach ($tl as $r) {
    $pdf->text($r['created_at'] . '  |  ' . STATUSES[$r['status_to']] . '  |  ' . $r['name'] . ($r['is_internal'] ? '  |  INTERNAL' : ''), 9, true);
    $pdf->text($r['note'], 10, false, 60); $pdf->gap(4);
}
$pdf->gap(); $pdf->rule(); $pdf->text('Generated on ' . date('Y-m-d H:i') . ' by ' . $u['name'] . ' (' . $u['role'] . ').', 8);
audit('pdf_report', $c['ref_no']);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="case_' . $c['ref_no'] . '.pdf"');
echo $pdf->output();
