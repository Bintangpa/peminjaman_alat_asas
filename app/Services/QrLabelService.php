<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Common\Mode;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class QrLabelService
{
    private const MM_TO_PT = 2.83464567;
    private const A4_WIDTH_PT = 595.28;
    private const A4_HEIGHT_PT = 841.89;

    public function makeSvgDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($payload);
    }

    /**
     * @return list<list<bool>>
     */
    public function makeBooleanMatrix(string $payload): array
    {
        $options = new QROptions([
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 1,
        ]);

        $qr = new QRCode($options);
        foreach (Mode::INTERFACES as $dataInterface) {
            if ($dataInterface::validateString($payload)) {
                $qr->addSegment(new $dataInterface($payload));
                break;
            }
        }

        return $qr->getQRMatrix()->getBooleanMatrix();
    }

    /**
     * Render printable sticker labels as a pure-PHP vector PDF (A4 portrait, offline-ready).
     *
     * @param  Collection<int, array<string, mixed>>  $labels
     */
    public function renderStickerPdf(Collection $labels): string
    {
        $marginPt = 8 * self::MM_TO_PT;
        $gapPt = 4 * self::MM_TO_PT;

        $pages = [];
        $stream = '';
        $cursorX = $marginPt;
        $cursorY = self::A4_HEIGHT_PT - $marginPt;
        $rowMaxHeight = 0.0;

        foreach ($labels as $item) {
            [$wMm, $hMm] = match ($item['ukuran']) {
                '30x15' => [30.0, 15.0],
                '20x50' => [50.0, 20.0],
                default => [50.0, 25.0],
            };

            $wPt = $wMm * self::MM_TO_PT;
            $hPt = $hMm * self::MM_TO_PT;

            if ($cursorX + $wPt > self::A4_WIDTH_PT - $marginPt + 0.01) {
                $cursorX = $marginPt;
                $cursorY -= ($rowMaxHeight + $gapPt);
                $rowMaxHeight = 0.0;
            }

            if ($cursorY - $hPt < $marginPt - 0.01) {
                $pages[] = $stream;
                $stream = '';
                $cursorX = $marginPt;
                $cursorY = self::A4_HEIGHT_PT - $marginPt;
                $rowMaxHeight = 0.0;
            }

            $stream .= $this->drawSticker(
                $cursorX,
                $cursorY - $hPt,
                $wPt,
                $hPt,
                $item['unit'],
                $item['ukuran'],
                $item['warna']
            );

            $cursorX += $wPt + $gapPt;
            $rowMaxHeight = max($rowMaxHeight, $hPt);
        }

        $pages[] = $stream;

        return $this->assemblePdf($pages);
    }

    private function drawSticker(
        float $x,
        float $y,
        float $w,
        float $h,
        object $unit,
        string $ukuran,
        string $hexColor
    ): string {
        $isSmall = $ukuran === '30x15';
        $isFlag = $ukuran === '20x50';

        $headH = ($isSmall ? 3.0 : ($isFlag ? 3.8 : 4.3)) * self::MM_TO_PT;
        $stripH = ($isSmall ? 1.4 : ($isFlag ? 1.8 : 2.2)) * self::MM_TO_PT;
        $pad = ($isSmall ? 1.1 : 1.8) * self::MM_TO_PT;

        [$r, $g, $b] = $this->hexToRgb($hexColor);

        // White background + dark border
        $cmd = sprintf("q\n1 1 1 rg %.2f %.2f %.2f %.2f re f\n", $x, $y, $w, $h);
        $cmd .= sprintf("0.06 0.09 0.16 RG 0.6 w %.2f %.2f %.2f %.2f re S\n", $x, $y, $w, $h);

        // Category color strip at bottom
        $cmd .= sprintf("%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n", $r, $g, $b, $x, $y, $w, $stripH);

        // Header divider
        $headerLineY = $y + $h - $headH;
        $cmd .= sprintf("0.80 0.84 0.88 RG 0.4 w %.2f %.2f m %.2f %.2f l S\n", $x, $headerLineY, $x + $w, $headerLineY);

        // Header text: SMK PGRI 2 PONOROGO
        $headFont = $isSmall ? 4.2 : ($isFlag ? 4.8 : 5.4);
        $cmd .= $this->pdfText('F2', $headFont, $x + $pad, $headerLineY + ($headH - $headFont) * 0.35, 'SMK PGRI 2 PONOROGO', [0.06, 0.09, 0.16]);

        // QR Code vector matrix
        $bodyH = $h - $headH - $stripH;
        $qrSize = min($bodyH - $pad * 1.4, ($isSmall ? 9.5 : ($isFlag ? 12.0 : 15.0)) * self::MM_TO_PT);
        $qrX = $x + $pad;
        $qrY = $y + $stripH + ($bodyH - $qrSize) / 2;

        $matrix = $this->makeBooleanMatrix($unit->kode_aset);
        $count = count($matrix);
        $cell = $count > 0 ? $qrSize / $count : 1.0;
        $cmd .= "0 0 0 rg\n";
        foreach ($matrix as $rowIdx => $row) {
            foreach ($row as $colIdx => $dark) {
                if ($dark) {
                    $mx = $qrX + $colIdx * $cell;
                    $my = $qrY + ($count - 1 - $rowIdx) * $cell;
                    $cmd .= sprintf("%.2f %.2f %.2f %.2f re f\n", $mx, $my, $cell + 0.05, $cell + 0.05);
                }
            }
        }

        // Right-side asset code & metadata
        $textX = $qrX + $qrSize + $pad;
        $codeFont = $isSmall ? 6.5 : ($isFlag ? 8.0 : 9.2);
        $metaFont = $isSmall ? 4.0 : ($isFlag ? 4.8 : 5.3);
        $topTextY = $headerLineY - $pad - $codeFont * 0.85;

        $cmd .= $this->pdfText('F3', $codeFont, $textX, $topTextY, $unit->kode_aset, [0.06, 0.09, 0.16]);

        $lineStep = $metaFont * 1.3;
        $namaAlat = Str::limit((string) $unit->alat->nama_alat, $isSmall ? 14 : 21);
        $cmd .= $this->pdfText('F2', $metaFont, $textX, $topTextY - $lineStep * 1.1, $namaAlat, [0.12, 0.16, 0.23]);

        $lineOffset = 2.1;
        if (! empty($unit->lokasi)) {
            $lokasi = Str::limit((string) $unit->lokasi, $isSmall ? 14 : 21);
            $cmd .= $this->pdfText('F1', $metaFont, $textX, $topTextY - $lineStep * $lineOffset, $lokasi, [0.28, 0.33, 0.41]);
            $lineOffset += 1.0;
        }
        if (! empty($unit->kode_kelompok)) {
            $kelompok = 'Meja ' . Str::limit((string) $unit->kode_kelompok, $isSmall ? 10 : 16);
            $cmd .= $this->pdfText('F1', $metaFont, $textX, $topTextY - $lineStep * $lineOffset, $kelompok, [0.06, 0.09, 0.16]);
        }

        return $cmd . "Q\n";
    }

    /**
     * @param  array{0:float,1:float,2:float}  $rgb
     */
    private function pdfText(string $font, float $size, float $x, float $y, string $text, array $rgb): string
    {
        $clean = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);

        return sprintf(
            "%.3f %.3f %.3f rg BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET\n",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $font,
            $size,
            $x,
            $y,
            $escaped
        );
    }

    /**
     * @return array{0:float,1:float,2:float}
     */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return [0.145, 0.388, 0.922];
        }

        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }

    /**
     * @param  list<string>  $pageStreams
     */
    private function assemblePdf(array $pageStreams): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold, 5: Courier-Bold
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>";

        $pageKids = [];
        $nextId = 6;
        foreach ($pageStreams as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>",
                self::A4_WIDTH_PT,
                self::A4_HEIGHT_PT,
                $contentId
            );
            $pageKids[] = "{$pageId} 0 R";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageKids) . "] /Count " . count($pageKids) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }
}
