<?php

namespace App\Services\Ingest;

use RuntimeException;
use Smalot\PdfParser\Parser;
use ZipArchive;

/**
 * Turns uploaded files into plain text. Images are not OCR'd here: they are
 * sent to the (multimodal) AI during fact extraction, and also used as photos.
 */
class FileExtractor
{
    public const MAX_CHARS = 20000;

    public function extract(string $absolutePath, string $mime, string $originalName): ?string
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $text = match (true) {
            $mime === 'application/pdf' || $ext === 'pdf' => $this->pdf($absolutePath),
            $ext === 'docx' => $this->docx($absolutePath),
            $ext === 'xlsx' => $this->xlsx($absolutePath),
            in_array($ext, ['csv', 'txt', 'md', 'tsv'], true) || str_starts_with($mime, 'text/') => file_get_contents($absolutePath),
            str_starts_with($mime, 'image/') => null,
            default => throw new RuntimeException("Unsupported file type: .{$ext}"),
        };

        if ($text === null) {
            return null;
        }

        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return mb_substr(trim($text), 0, self::MAX_CHARS);
    }

    private function pdf(string $path): string
    {
        $pdf = (new Parser)->parseFile($path);
        $text = $pdf->getText();
        if (trim($text) === '') {
            throw new RuntimeException('This PDF has no selectable text (it may be a scan). Upload it as photos instead.');
        }

        return $text;
    }

    private function docx(string $path): string
    {
        $xml = $this->zipEntry($path, 'word/document.xml');
        $xml = preg_replace('/<\/w:p>/', "\n", $xml);
        $xml = preg_replace('/<w:tab\/>/', "\t", $xml);

        return html_entity_decode(strip_tags($xml));
    }

    private function xlsx(string $path): string
    {
        // Minimal reader: shared strings + sheet1 cell values in row order.
        $shared = [];
        try {
            $ss = simplexml_load_string($this->zipEntry($path, 'xl/sharedStrings.xml'));
            foreach ($ss->si as $si) {
                $shared[] = trim(strip_tags($si->asXML()));
            }
        } catch (RuntimeException) {
        }

        $sheet = simplexml_load_string($this->zipEntry($path, 'xl/worksheets/sheet1.xml'));
        $lines = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $v = (string) $c->v;
                if ((string) $c['t'] === 's') {
                    $v = $shared[(int) $v] ?? '';
                } elseif ((string) $c['t'] === 'inlineStr') {
                    $v = (string) $c->is->t;
                }
                $cells[] = $v;
            }
            $lines[] = implode(' | ', $cells);
        }

        return implode("\n", $lines);
    }

    private function zipEntry(string $path, string $entry): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Could not open the document.');
        }
        $content = $zip->getFromName($entry);
        $zip->close();
        if ($content === false) {
            throw new RuntimeException("Document is missing {$entry}.");
        }

        return $content;
    }
}
