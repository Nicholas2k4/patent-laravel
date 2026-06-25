<?php

namespace App\Services;

use PhpOffice\PhpWord\TemplateProcessor;
use Illuminate\Support\Str;
use ZipArchive;

class PatentDocxService
{
    private const LINES_PER_PAGE = 30;

    private const CHARS_PER_LINE = 60;

    private const COURIER_CHAR_TWIPS = 144;

    // Empty paragraph
    private const EMPTY_PARA = '<w:p w:rsidR="006976AD" w:rsidRDefault="006976AD" w:rsidP="00754AFB"><w:pPr><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:jc w:val="both"/><w:rPr><w:rFonts w:ascii="Courier New" w:eastAsia="Times New Roman" w:hAnsi="Courier New" w:cs="Times New Roman"/><w:noProof/><w:sz w:val="24"/><w:szCs w:val="20"/></w:rPr></w:pPr></w:p>';

    // Default paragraph properties for body text (Courier New 12pt, 1.5 line spacing, justified).
    private const BODY_PPR = '<w:pPr><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:jc w:val="both"/></w:pPr>';

    // Sub-heading: bold line, not justified (avoids gap-stretching), a bit of extra spacing above.
    private const HEADING_PPR = '<w:pPr><w:spacing w:before="240" w:after="120" w:line="360" w:lineRule="auto"/><w:jc w:val="left"/></w:pPr>';

    // List item (bullet / numbered): hanging indent so wrapped lines align with text.
    private const LIST_PPR = '<w:pPr><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:ind w:left="720" w:hanging="720"/><w:jc w:val="both"/></w:pPr>';

    // Nested list item (lettered a., b., c.): deeper indent so it sits under the numbered item's text.
    private const LIST_NESTED_PPR = '<w:pPr><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:ind w:left="1440" w:hanging="720"/><w:jc w:val="both"/></w:pPr>';

    private const RUN_RPR_BASE = '<w:rFonts w:ascii="Courier New" w:eastAsia="Times New Roman" w:hAnsi="Courier New" w:cs="Times New Roman"/><w:sz w:val="24"/><w:szCs w:val="24"/>';

    private const MARKER_PATTERNS = [
        'PTNPAD_KLAIM'   => '/(<w:p\b[^>]*>(?:(?!<\/w:p>).)*?PTNPAD_KLAIM.*?<\/w:p>)/s',
        'PTNPAD_ABSTRAK' => '/(<w:p\b[^>]*>(?:(?!<\/w:p>).)*?PTNPAD_ABSTRAK.*?<\/w:p>)/s',
        'PTNPAD_IMAGES'  => '/(<w:p\b[^>]*>(?:(?!<\/w:p>).)*?PTNPAD_IMAGES.*?<\/w:p>)/s',
    ];

    // Fields rendered as rich markdown (may contain bold/bullets/numbering).
    private const RICH_FIELDS = [
        'BIDANG_TEKNIK_INVENSI'  => 'bidang_teknik_invensi',
        'LATAR_BELAKANG_MASALAH' => 'latar_belakang_masalah',
        'URAIAN_SINGKAT_INVENSI' => 'uraian_singkat_invensi',
        'URAIAN_SINGKAT_GAMBAR'  => 'uraian_singkat_gambar',
        'URAIAN_LENGKAP_INVENSI' => 'uraian_lengkap_invensi',
        'KLAIM'                  => 'klaim',
        'ABSTRAK'                => 'abstrak',
    ];

    // Page content area (A4 minus margins/header): width 8765 twips, height ~13000 twips.
    private const IMG_MAX_W_EMU = 5_400_000; // ~5.9 inches
    private const IMG_MAX_H_EMU = 7_200_000; // ~7.87 inches 

    private string $templatePath;

    public function __construct()
    {
        $this->templatePath = storage_path('templates/template_paten-3.docx');
    }

    /**
     * @param array<string,string> $data
     * @param list<string> $imagePaths Absolute filesystem paths to images (PNG/JPG).
     */
    public function generate(array $data, array $imagePaths = []): string
    {
        $templateProcessor = new TemplateProcessor($this->templatePath);

        // Only the title goes through PhpWord setValue (plain text, no markdown).
        $title = str_replace(["\r\n", "\r", "\n"], ' ', (string) ($data['judul_invensi'] ?? ''));
        $templateProcessor->setValue('JUDUL_INVENSI', htmlspecialchars($title, ENT_XML1 | ENT_QUOTES));

        $outputPath = storage_path('app/temp/patent_' . Str::uuid() . '.docx');
        if (!is_dir(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0775, true);
        }
        $templateProcessor->saveAs($outputPath);

        $this->postProcessDocx($outputPath, $data, $imagePaths);

        return $outputPath;
    }

    /**
     * Replaces rich-field placeholders with markdown-rendered paragraphs,
     * then applies padding and image injection.
     *
     * @param array<string,string> $data
     * @param list<string> $imagePaths
     */
    private function postProcessDocx(string $docxPath, array $data, array $imagePaths): void
    {
        $zip = new ZipArchive();
        if ($zip->open($docxPath, ZipArchive::CHECKCONS) !== true) {
            return;
        }
        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            return;
        }

        foreach (self::RICH_FIELDS as $placeholder => $dataKey) {
            $content = (string) ($data[$dataKey] ?? '');
            $content = str_replace(['\\n', '\\"'], ["\n", '"'], $content);
            $content = str_replace(["\r\n", "\r"], "\n", $content);
            $xml = $this->replaceFieldPlaceholder($xml, $placeholder, $content);
        }

        preg_match_all('/<w:p\b[^>]*>.*?<\/w:p>/s', $xml, $m);
        $paragraphs = $m[0];

        $klaimIdx   = null;
        $abstrakIdx = null;
        foreach ($paragraphs as $i => $p) {
            $text = $this->paraText($p);
            $hasPb = str_contains($p, 'pageBreakBefore');
            if ($text === 'Klaim' && $hasPb) {
                $klaimIdx = $i;
            } elseif ($text === 'Abstrak' && $hasPb) {
                $abstrakIdx = $i;
                break;
            }
        }

        $klaimPadding = 0;
        if ($klaimIdx !== null && $abstrakIdx !== null) {
            $klaimLines = 0;
            for ($i = $klaimIdx; $i < $abstrakIdx; $i++) {
                $p = $paragraphs[$i];
                if (str_contains($p, 'PTNPAD_KLAIM')) break; // exclude the marker paragraph from line count
                $klaimLines += $this->paraLines($p);
            }
            $klaimPadding = $this->paddingNeeded($klaimLines);
        }

        $abstrakPadding = 0;
        if ($abstrakIdx !== null) {
            $abstrakLines = 0;
            $total        = count($paragraphs);
            for ($i = $abstrakIdx; $i < $total; $i++) {
                $p = $paragraphs[$i];
                if (str_contains($p, 'PTNPAD_ABSTRAK')) break;
                $abstrakLines += $this->paraLines($p);
            }
            $abstrakPadding = $this->paddingNeeded($abstrakLines);
        }

        foreach ([
            'PTNPAD_KLAIM'   => $klaimPadding,
            'PTNPAD_ABSTRAK' => $abstrakPadding,
        ] as $marker => $count) {
            $xml = preg_replace(
                self::MARKER_PATTERNS[$marker],
                $this->buildPaddingXml($count),
                $xml
            );
        }

        $imageXml = $this->buildImagesXml($zip, $imagePaths);
        $xml = preg_replace(
            self::MARKER_PATTERNS['PTNPAD_IMAGES'],
            $imageXml,
            $xml
        );

        $zip->addFromString('word/document.xml', $xml);

        if ($imageXml !== '') {
            $this->ensureContentTypes($zip, $imagePaths);
        }

        $zip->close();
    }

    /**
     * Locate the paragraph containing ${PLACEHOLDER} and replace the whole paragraph
     * with markdown-rendered paragraphs. The first rendered paragraph inherits the
     * template paragraph's pPr (preserves pageBreakBefore, indent, rPr, etc.).
     */
    private function replaceFieldPlaceholder(string $xml, string $placeholder, string $content): string
    {
        $needle      = preg_quote('${' . $placeholder . '}', '/');
        $paraPattern = '/<w:p\b[^>]*>(?:(?!<\/w:p>).)*?' . $needle . '.*?<\/w:p>/s';

        if (!preg_match($paraPattern, $xml, $match)) {
            $rendered = $this->renderMarkdown($content, null);
            return str_replace('${' . $placeholder . '}', $rendered, $xml);
        }

        $matchedPara = $match[0];
        $templatePPr = null;
        if (preg_match('/<w:pPr>.*?<\/w:pPr>/s', $matchedPara, $pm)) {
            $templatePPr = $pm[0];
        }

        $rendered = $this->renderMarkdown($content, $templatePPr);
        $pos      = strpos($xml, $matchedPara);
        if ($pos === false) {
            return $xml;
        }
        return substr($xml, 0, $pos) . $rendered . substr($xml, $pos + strlen($matchedPara));
    }

    /**
     * Render markdown content as a string of <w:p>...</w:p> blocks.
     * First paragraph uses $templatePPr to preserve section styling.
     */
    private function renderMarkdown(string $md, ?string $templatePPr): string
    {
        $md = trim($md);
        if ($md === '') {
            return '<w:p>' . ($templatePPr ?? self::BODY_PPR) . '</w:p>';
        }

        $lines = preg_split('/\n+/', $md);
        $out   = '';
        $first = true;

        foreach ($lines as $line) {
            $line = rtrim($line);
            if ($line === '') continue;

            $block = $this->classifyLine($line);
            $pPr   = $this->selectPPr($block, $first, $templatePPr);
            $runs  = '';

            if ($block['prefix'] !== '') {
                $runs .= $this->textRun($block['prefix'], false, false);
            }
            $runs .= $this->renderInlineRuns($block['text'], $block['type'] === 'heading');

            if ($runs === '') {
                $runs = $this->textRun('', false, false);
            }

            $out .= '<w:p>' . $pPr . $runs . '</w:p>';
            $first = false;
        }

        if ($out === '') {
            return '<w:p>' . ($templatePPr ?? self::BODY_PPR) . '</w:p>';
        }
        return $out;
    }

    /**
     * @return array{type:string,text:string,prefix:string}
     */
    private function classifyLine(string $line): array
    {
        $trimmed = ltrim($line);

        if (preg_match('/^(\d+)[.\)]\s+(.+)$/s', $trimmed, $m)) {
            return ['type' => 'numbered', 'text' => $m[2], 'prefix' => $m[1] . '.  '];
        }
        if (preg_match('/^([a-z])[.\)]\s+(.+)$/s', $trimmed, $m)) {
            return ['type' => 'lettered', 'text' => $m[2], 'prefix' => $m[1] . '.  '];
        }
        if (preg_match('/^(?!\*\*)([\*\-])\s+(.+)$/s', $trimmed, $m)) {
            return ['type' => 'bullet', 'text' => $m[2], 'prefix' => '•  '];
        }
        if (preg_match('/^\*\*(.+?)\*\*\s*(:?)\s*$/s', $trimmed, $m)) {
            return ['type' => 'heading', 'text' => $m[1] . $m[2], 'prefix' => ''];
        }
        return ['type' => 'paragraph', 'text' => $trimmed, 'prefix' => ''];
    }

    private function selectPPr(array $block, bool $first, ?string $templatePPr): string
    {
        if ($first && $templatePPr !== null) {
            // Keep template pPr so pageBreakBefore + section indent + rPr are preserved.
            return $templatePPr;
        }
        return match ($block['type']) {
            'heading'             => self::HEADING_PPR,
            'lettered'            => self::LIST_NESTED_PPR,
            'bullet', 'numbered'  => self::LIST_PPR,
            default               => self::BODY_PPR,
        };
    }

    /**
     * Parse inline markdown (**bold**, *italic*, `code`) in text and emit <w:r> runs.
     */
    private function renderInlineRuns(string $text, bool $boldDefault = false): string
    {
        if ($text === '') return '';

        $runs = '';
        $pos  = 0;
        $len  = strlen($text);
        $pattern = '/\*\*(.+?)\*\*|(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)|`([^`]+)`/s';

        while ($pos < $len) {
            if (preg_match($pattern, $text, $m, PREG_OFFSET_CAPTURE, $pos)) {
                $matchStart = $m[0][1];
                if ($matchStart > $pos) {
                    $runs .= $this->textRun(
                        substr($text, $pos, $matchStart - $pos),
                        $boldDefault,
                        false
                    );
                }
                if ($m[1][1] !== -1 && $m[1][0] !== '') {
                    $runs .= $this->textRun($m[1][0], true, false);
                } elseif ($m[2][1] !== -1 && $m[2][0] !== '') {
                    $runs .= $this->textRun($m[2][0], $boldDefault, true);
                } elseif ($m[3][1] !== -1 && $m[3][0] !== '') {
                    $runs .= $this->textRun($m[3][0], $boldDefault, false);
                }
                $pos = $matchStart + strlen($m[0][0]);
            } else {
                $runs .= $this->textRun(substr($text, $pos), $boldDefault, false);
                break;
            }
        }
        return $runs;
    }

    private function textRun(string $text, bool $bold, bool $italic): string
    {
        $rPr = '<w:rPr>' . self::RUN_RPR_BASE;
        if ($bold)   $rPr .= '<w:b/><w:bCs/>';
        if ($italic) $rPr .= '<w:i/><w:iCs/>';
        $rPr .= '</w:rPr>';

        $safe = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<w:r>' . $rPr . '<w:t xml:space="preserve">' . $safe . '</w:t></w:r>';
    }

    /**
     * Count the visual line count of a paragraph by word-wrapping its text at
     * CHARS_PER_LINE, with first-line indent (w:firstLine) narrowing the first line.
     * Legacy <w:br/> soft breaks are treated as line breaks within the same paragraph.
     */
    private function paraLines(string $paraXml): int
    {
        $firstLineBudget = self::CHARS_PER_LINE;
        if (preg_match('/<w:ind\b[^\/]*\bw:firstLine="(\d+)"/', $paraXml, $mi)) {
            $indent = (int) $mi[1];
            $firstLineBudget = max(10, self::CHARS_PER_LINE - (int) floor($indent / self::COURIER_CHAR_TWIPS));
        }

        $segments = preg_split('/<w:br\b[^\/]*\/>/s', $paraXml);
        $total    = 0;
        $isFirstSegment = true;

        foreach ($segments as $seg) {
            preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $seg, $mm);
            $text = implode('', $mm[1]);
            $text = html_entity_decode($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $firstBudget = $isFirstSegment ? $firstLineBudget : self::CHARS_PER_LINE;
            $total += $this->wrapLineCount($text, $firstBudget, self::CHARS_PER_LINE);
            $isFirstSegment = false;
        }

        return max(1, $total);
    }

    private function wrapLineCount(string $text, int $firstCap, int $cap): int
    {
        $text = trim($text);
        if ($text === '') return 1;

        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false || empty($words)) return 1;

        $lines  = 0;
        $line   = '';
        $budget = $firstCap;

        foreach ($words as $w) {
            $candidate = $line === '' ? $w : $line . ' ' . $w;
            if (mb_strlen($candidate) > $budget) {
                if ($line !== '') {
                    $lines++;
                    $budget = $cap;
                }
                $wLen = mb_strlen($w);
                if ($wLen > $budget) {
                    $extra = (int) floor(($wLen - 1) / $budget);
                    $lines += $extra;
                    $line = mb_substr($w, $extra * $budget);
                } else {
                    $line = $w;
                }
            } else {
                $line = $candidate;
            }
        }
        if ($line !== '') $lines++;
        return max(1, $lines);
    }

    private function paraText(string $paraXml): string
    {
        preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $paraXml, $m);
        return trim(implode('', $m[1]));
    }

    private function paddingNeeded(int $contentLines): int
    {
        $remainder = $contentLines % self::LINES_PER_PAGE;
        if ($remainder === 0) {
            return 0;
        }
        return self::LINES_PER_PAGE - $remainder;
    }

    private function buildPaddingXml(int $count): string
    {
        if ($count <= 0) return '';
        return implode('', array_fill(0, $count, self::EMPTY_PARA));
    }

    /**
     * Adds image parts + relationships to the zip and returns the paragraphs
     * XML that replaces the PTNPAD_IMAGES marker paragraph.
     *
     * @param list<string> $imagePaths
     */
    private function buildImagesXml(ZipArchive $zip, array $imagePaths): string
    {
        if (empty($imagePaths)) {
            return '';
        }

        $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
        if ($relsXml === false) {
            return '';
        }

        $existingIds = [];
        if (preg_match_all('/\sId="rId(\d+)"/', $relsXml, $mm)) {
            foreach ($mm[1] as $n) $existingIds[] = (int) $n;
        }
        $nextRid = (empty($existingIds) ? 100 : max($existingIds)) + 1;

        $newRels  = '';
        $paraXml  = '';
        $imgIndex = 0;

        foreach ($imagePaths as $absPath) {
            if (!is_file($absPath) || !is_readable($absPath)) {
                continue;
            }
            $info = @getimagesize($absPath);
            if ($info === false) {
                continue;
            }
            [$pxW, $pxH] = $info;
            $mime = $info['mime'] ?? 'image/png';
            $ext = match ($mime) {
                'image/jpeg', 'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                default => pathinfo($absPath, PATHINFO_EXTENSION) ?: 'png',
            };

            $imgIndex++;
            $mediaName = sprintf('image_gambar_%d.%s', $imgIndex, $ext);
            $mediaZipPath = 'word/media/' . $mediaName;
            if (!$zip->addFile($absPath, $mediaZipPath)) {
                $bytes = @file_get_contents($absPath);
                if ($bytes === false) continue;
                $zip->addFromString($mediaZipPath, $bytes);
            }

            $rid = 'rId' . $nextRid++;
            $newRels .= sprintf(
                '<Relationship Id="%s" Type="%s" Target="%s"/>',
                $rid,
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image',
                'media/' . $mediaName
            );

            [$cx, $cy] = $this->fitEmu($pxW, $pxH);
            $paraXml .= $this->buildImageParagraphs($rid, $imgIndex, $cx, $cy, $imgIndex === 1);
        }

        if ($newRels !== '') {
            $relsXml = preg_replace('/<\/Relationships>\s*$/', $newRels . '</Relationships>', $relsXml, 1);
            $zip->addFromString('word/_rels/document.xml.rels', $relsXml);
        }

        return $paraXml;
    }

    /**
     * @return array{0:int,1:int} [cx, cy] in EMU, preserving aspect ratio.
     */
    private function fitEmu(int $pxW, int $pxH): array
    {
        if ($pxW <= 0 || $pxH <= 0) {
            return [self::IMG_MAX_W_EMU, (int) (self::IMG_MAX_W_EMU * 0.75)];
        }
        // Assume 96 DPI -> 1 px = 9525 EMU
        $cxNatural = $pxW * 9525;
        $cyNatural = $pxH * 9525;
        $scale = min(
            self::IMG_MAX_W_EMU / $cxNatural,
            self::IMG_MAX_H_EMU / $cyNatural,
            1.0
        );
        return [(int) round($cxNatural * $scale), (int) round($cyNatural * $scale)];
    }

    private function buildImageParagraphs(string $rid, int $idx, int $cx, int $cy, bool $isFirst): string
    {
        // First image flows from the already-padded abstrak page boundary; skip pageBreakBefore.
        // Subsequent images each start on their own page.
        $picId = 1000 + $idx;
        $pageBreak = $isFirst ? '' : '<w:pageBreakBefore/>';
        $drawingPPr = '<w:pPr>' . $pageBreak . '<w:spacing w:after="0" w:line="240" w:lineRule="auto"/><w:jc w:val="center"/></w:pPr>';

        $drawing = ''
            . '<w:r><w:rPr><w:noProof/></w:rPr>'
            . '<w:drawing>'
            . '<wp:inline distT="0" distB="0" distL="0" distR="0">'
            . sprintf('<wp:extent cx="%d" cy="%d"/>', $cx, $cy)
            . '<wp:effectExtent l="0" t="0" r="0" b="0"/>'
            . sprintf('<wp:docPr id="%d" name="Gambar %d"/>', $picId, $idx)
            . '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . sprintf('<pic:nvPicPr><pic:cNvPr id="%d" name="Gambar %d"/><pic:cNvPicPr/></pic:nvPicPr>', $picId, $idx)
            . sprintf('<pic:blipFill><a:blip r:embed="%s"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>', $rid)
            . '<pic:spPr>'
            . '<a:xfrm><a:off x="0" y="0"/>'
            . sprintf('<a:ext cx="%d" cy="%d"/>', $cx, $cy)
            . '</a:xfrm>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
            . '</pic:spPr>'
            . '</pic:pic>'
            . '</a:graphicData>'
            . '</a:graphic>'
            . '</wp:inline>'
            . '</w:drawing>'
            . '</w:r>';

        $imageParagraph = '<w:p>' . $drawingPPr . $drawing . '</w:p>';

        $captionParagraph = '<w:p>'
            . '<w:pPr><w:spacing w:before="120" w:after="0" w:line="240" w:lineRule="auto"/><w:jc w:val="center"/></w:pPr>'
            . '<w:r>'
            . '<w:rPr><w:rFonts w:ascii="Courier New" w:hAnsi="Courier New" w:cs="Courier New"/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr>'
            . sprintf('<w:t xml:space="preserve">Gambar %d</w:t>', $idx)
            . '</w:r>'
            . '</w:p>';

        return $imageParagraph . $captionParagraph;
    }

    /**
     * Ensure Content_Types.xml declares the extensions used by the added images.
     *
     * @param list<string> $imagePaths
     */
    private function ensureContentTypes(ZipArchive $zip, array $imagePaths): void
    {
        $ct = $zip->getFromName('[Content_Types].xml');
        if ($ct === false) return;

        $needed = [];
        foreach ($imagePaths as $p) {
            $info = @getimagesize($p);
            if ($info === false) continue;
            $mime = $info['mime'] ?? '';
            $ext = match ($mime) {
                'image/jpeg', 'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                default => strtolower(pathinfo($p, PATHINFO_EXTENSION) ?: ''),
            };
            if ($ext === '') continue;
            $needed[$ext] = $mime ?: match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                default => 'application/octet-stream',
            };
        }

        $changed = false;
        foreach ($needed as $ext => $mime) {
            $pattern = '/<Default\s+Extension="' . preg_quote($ext, '/') . '"/i';
            if (!preg_match($pattern, $ct)) {
                $entry = sprintf('<Default Extension="%s" ContentType="%s"/>', $ext, $mime);
                $ct = preg_replace('/(<Types\b[^>]*>)/', '$1' . $entry, $ct, 1);
                $changed = true;
            }
        }

        if ($changed) {
            $zip->addFromString('[Content_Types].xml', $ct);
        }
    }

    public function cleanupOldFiles(): void
    {
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) return;
        foreach (glob($tempDir . '/patent_*.docx') as $file) {
            if (filemtime($file) < (time() - 3600)) @unlink($file);
        }
    }
}
