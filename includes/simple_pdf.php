<?php

class SimplePdf
{
    private $pages = [];
    private $currentPage = -1;
    private $pageWidth = 595.28;
    private $pageHeight = 841.89;

    public function addPage()
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->setDrawColor(45, 59, 91);
        $this->setFillColor(255, 255, 255);
        $this->setTextColor(20, 28, 45);
        $this->setLineWidth(0.3);
    }

    private function ensurePage()
    {
        if ($this->currentPage < 0) {
            $this->addPage();
        }
    }

    private function mmToPt($value)
    {
        return $value * 72 / 25.4;
    }

    private function yFromTop($value)
    {
        return $this->pageHeight - $this->mmToPt($value);
    }

    private function rgbComponent($value)
    {
        return max(0, min(255, (int) $value)) / 255;
    }

    private function escapeText($text)
    {
        $text = (string) $text;
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }

        $replacements = [
            '–' => '-',
            '—' => '-',
            '•' => '-',
            '…' => '...',
            '€' => 'EUR',
            '£' => 'GBP',
            '’' => "'",
            '“' => '"',
            '”' => '"',
        ];

        $text = strtr($text, $replacements);
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return $text;
    }

    private function append($command)
    {
        $this->ensurePage();
        $this->pages[$this->currentPage] .= $command . "\n";
    }

    public function setLineWidth($value)
    {
        $this->append($this->mmToPt($value) . ' w');
    }

    public function setDrawColor($red, $green, $blue)
    {
        $this->append(sprintf('%.3F %.3F %.3F RG', $this->rgbComponent($red), $this->rgbComponent($green), $this->rgbComponent($blue)));
    }

    public function setFillColor($red, $green, $blue)
    {
        $this->append(sprintf('%.3F %.3F %.3F rg', $this->rgbComponent($red), $this->rgbComponent($green), $this->rgbComponent($blue)));
    }

    public function setTextColor($red, $green, $blue)
    {
        $this->append(sprintf('%.3F %.3F %.3F rg', $this->rgbComponent($red), $this->rgbComponent($green), $this->rgbComponent($blue)));
    }

    public function text($x, $y, $text, $size = 12, $bold = false)
    {
        $fontName = $bold ? 'F2' : 'F1';
        $xPt = $this->mmToPt($x);
        $yPt = $this->yFromTop($y);
        $safeText = $this->escapeText($text);

        $this->append("BT /{$fontName} {$size} Tf 1 0 0 1 {$xPt} {$yPt} Tm ({$safeText}) Tj ET");
    }

    public function textRight($x, $y, $text, $size = 12, $bold = false)
    {
        $width = $this->estimateTextWidth($text, $size);
        return $this->text($x - $width, $y, $text, $size, $bold);
    }

    private function estimateTextWidth($text, $size)
    {
        $length = strlen((string) $text);
        return $length * $size * 0.18;
    }

    public function multiLineText($x, $y, $text, $size = 12, $bold = false, $lineHeight = 6)
    {
        $lines = preg_split('/\n/', (string) $text);
        $currentY = $y;

        foreach ($lines as $line) {
            $this->text($x, $currentY, $line, $size, $bold);
            $currentY += $lineHeight;
        }
    }

    public function wrappedText($x, $y, $text, $maxWidth, $size = 12, $bold = false, $lineHeight = 6)
    {
        $lines = $this->wrapText($text, $maxWidth, $size);
        $currentY = $y;

        foreach ($lines as $line) {
            $this->text($x, $currentY, $line, $size, $bold);
            $currentY += $lineHeight;
        }

        return $currentY;
    }

    public function wrapText($text, $maxWidth, $size = 12)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [''];
        }

        $words = preg_split('/\s+/', $text);
        $lines = [];
        $currentLine = '';
        $maxChars = max(1, (int) floor(($maxWidth * 2.2) / max(1, $size)));

        foreach ($words as $word) {
            $testLine = $currentLine === '' ? $word : $currentLine . ' ' . $word;

            if (strlen($testLine) <= $maxChars) {
                $currentLine = $testLine;
                continue;
            }

            if ($currentLine !== '') {
                $lines[] = $currentLine;
            }

            while (strlen($word) > $maxChars) {
                $lines[] = substr($word, 0, $maxChars);
                $word = substr($word, $maxChars);
            }

            $currentLine = $word;
        }

        if ($currentLine !== '') {
            $lines[] = $currentLine;
        }

        return $lines ?: [''];
    }

    public function line($x1, $y1, $x2, $y2)
    {
        $x1Pt = $this->mmToPt($x1);
        $y1Pt = $this->yFromTop($y1);
        $x2Pt = $this->mmToPt($x2);
        $y2Pt = $this->yFromTop($y2);

        $this->append("{$x1Pt} {$y1Pt} m {$x2Pt} {$y2Pt} l S");
    }

    public function rect($x, $y, $width, $height, $style = 'S')
    {
        $xPt = $this->mmToPt($x);
        $yPt = $this->yFromTop($y + $height);
        $widthPt = $this->mmToPt($width);
        $heightPt = $this->mmToPt($height);
        $operator = 'S';

        if ($style === 'F') {
            $operator = 'f';
        } elseif ($style === 'B') {
            $operator = 'B';
        }

        $this->append("{$xPt} {$yPt} {$widthPt} {$heightPt} re {$operator}");
    }

    public function output($filename = 'document.pdf', $download = false)
    {
        if (!$this->pages) {
            $this->addPage();
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $nextId = 5;
        $pageIds = [];

        foreach ($this->pages as $pageContent) {
            $contentId = $nextId;
            $pageId = $nextId + 1;
            $nextId += 2;

            $objects[$contentId] = "<< /Length " . strlen($pageContent) . " >>\nstream\n" . $pageContent . "endstream";
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->pageWidth . ' ' . $this->pageHeight . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $pageIds[] = $pageId . ' 0 R';
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $pageIds) . '] /Count ' . count($pageIds) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        $objectCount = max(array_keys($objects));

        for ($i = 1; $i <= $objectCount; $i++) {
            $offsets[$i] = strlen($pdf);
            $pdf .= $i . " 0 obj\n" . $objects[$i] . "\nendobj\n";
        }

        $startXref = strlen($pdf);
        $pdf .= "xref\n0 " . ($objectCount + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= $objectCount; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . ($objectCount + 1) . " /Root 1 0 R >>\nstartxref\n" . $startXref . "\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));

        if ($download) {
            header('Content-Disposition: attachment; filename="' . $filename . '"');
        } else {
            header('Content-Disposition: inline; filename="' . $filename . '"');
        }

        echo $pdf;
        exit();
    }
}
