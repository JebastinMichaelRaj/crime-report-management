<?php
/** Minimal dependency-free PDF writer (A4, Helvetica, text only). */
class SimplePdf {
    private array $pages = []; private array $cur = []; private float $y = 800;
    private function esc(string $s): string {
        $s = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s) ?: $s;
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }
    private function newPage(): void { if ($this->cur) $this->pages[] = $this->cur; $this->cur = []; $this->y = 800; }
    public function text(string $s, int $size = 10, bool $bold = false, int $x = 50): void {
        foreach (explode("\n", wordwrap($s, (int)(900 / $size), "\n", true)) as $line) {
            if ($this->y < 60) $this->newPage();
            $this->cur[] = sprintf('BT /%s %d Tf %d %.1f Td (%s) Tj ET', $bold ? 'F2' : 'F1', $size, $x, $this->y, $this->esc($line));
            $this->y -= $size * 1.5;
        }
    }
    public function gap(int $n = 8): void { $this->y -= $n; }
    public function rule(): void { if ($this->y < 60) $this->newPage(); $this->cur[] = sprintf('0.6 w 50 %.1f m 545 %.1f l S', $this->y + 4, $this->y + 4); $this->y -= 8; }
    public function output(): string {
        if ($this->cur) { $this->pages[] = $this->cur; $this->cur = []; }
        $o = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
              4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
        $kids = []; $n = 5;
        foreach ($this->pages as $pg) {
            $st = implode("\n", $pg); $kids[] = "$n 0 R";
            $o[$n] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents " . ($n + 1) . " 0 R >>";
            $o[$n + 1] = '<< /Length ' . strlen($st) . " >>\nstream\n$st\nendstream"; $n += 2;
        }
        $o[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($o); $out = "%PDF-1.4\n"; $off = [];
        foreach ($o as $i => $b) { $off[$i] = strlen($out); $out .= "$i 0 obj\n$b\nendobj\n"; }
        $x = strlen($out); $out .= "xref\n0 " . (count($o) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $f) $out .= sprintf("%010d 00000 n \n", $f);
        return $out . "trailer\n<< /Size " . (count($o) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
    }
}
