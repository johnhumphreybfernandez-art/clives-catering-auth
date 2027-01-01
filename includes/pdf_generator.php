<?php
/**
 * Official CLIVES Government Booking PDF Generator (Pure PHP PDF 1.4)
 *
 * Preserves the official Clives Foods and Catering Services layout:
 * - Logo + Header (351 T. Sanchez St., Butuan City, Contact No., VAT REGISTERED)
 * - Date + 3-line Recipient/Office/Venue block
 * - 5-Column Table (QTY. | UNIT | DESCRIPTION | UNIT COST | TOTAL) + TOTAL row
 * - Signatories (Prepared by: SHERIZ B. FERNANDEZ, Supervisor | Received by / Date)
 */

declare(strict_types=1);

/**
 * Escape text for PDF literal strings (Windows-1252 / ASCII safe).
 */
function pdf_escape(string $text): string
{
    $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
    if ($converted === false) {
        $converted = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
    }
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $converted);
}

/**
 * Wrap text to fit within a given character width.
 */
function pdf_wrap_lines(string $text, int $maxChars): array
{
    $paragraphs = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
    $lines = [];
    foreach ($paragraphs as $para) {
        $wrapped = wordwrap(trim($para), $maxChars, "\n", true);
        foreach (explode("\n", $wrapped) as $line) {
            if ($line !== '') {
                $lines[] = $line;
            }
        }
    }
    return $lines;
}

/**
 * Build and return raw PDF binary bytes for a Government booking.
 */
function generate_government_booking_pdf(array $booking, string $logoJpgPath): string
{
    // Letter portrait in points (612 x 792)
    $pageW = 612.0;
    $pageH = 792.0;

    // Helper to convert top-down Y coordinate to PDF bottom-up Y
    $yPdf = static fn (float $topY): float => $pageH - $topY;

    $stream = '';

    // -----------------------------------------------------------------------
    // 1. Header: Logo + Company Name, Address, Contact, VAT REGISTERED
    // -----------------------------------------------------------------------
    $hasLogo = is_file($logoJpgPath);
    if ($hasLogo) {
        $imgInfo = @getimagesize($logoJpgPath);
        if ($imgInfo && $imgInfo[2] === IMAGETYPE_JPEG) {
            // Draw logo at top-left (x=48, topY=38, w=78, h=78)
            $logoTop = 38.0;
            $logoW = 78.0;
            $logoH = 78.0;
            $stream .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q\n", $logoW, $logoH, 48.0, $pageH - $logoTop - $logoH);
        } else {
            $hasLogo = false;
        }
    }

    // Centered company header beside logo
    $stream .= "BT\n";
    $stream .= "/F2 17 Tf\n";
    $stream .= sprintf("1 0 0 1 168 %.2F Tm (%s) Tj\n", $yPdf(64.0), pdf_escape('Clives Foods and Catering Services'));
    $stream .= "/F2 9.5 Tf\n";
    $stream .= sprintf("1 0 0 1 242 %.2F Tm (%s) Tj\n", $yPdf(82.0), pdf_escape('351 T.SANCHEZ ST., BUTUAN CITY'));
    $stream .= sprintf("1 0 0 1 218 %.2F Tm (%s) Tj\n", $yPdf(96.0), pdf_escape('CONTACT NO. 09486609696/09482296182'));

    // VAT REGISTERED centered
    $stream .= "/F2 14 Tf\n";
    $stream .= sprintf("1 0 0 1 245 %.2F Tm (%s) Tj\n", $yPdf(138.0), pdf_escape('VAT REGISTERED'));
    $stream .= "ET\n";

    // -----------------------------------------------------------------------
    // 2. Date & 3-Line Recipient / Office / Venue Block
    // -----------------------------------------------------------------------
    $docDate = date('F d, Y');
    $deptName = $booking['government_department'] === 'Other'
        ? (string) ($booking['government_office_other'] ?? '')
        : (string) ($booking['government_department'] ?? '');
    $clientLine = trim((string) ($booking['client_full_name'] ?? ''));
    if (!empty($booking['contact_number'])) {
        $clientLine .= ' (' . $booking['contact_number'] . ')';
    }
    $venueLine = (string) ($booking['event_venue'] ?? '');

    // Date on right
    $stream .= "BT /F1 10 Tf\n";
    $stream .= sprintf("1 0 0 1 428 %.2F Tm (%s) Tj\n", $yPdf(168.0), pdf_escape('Date:'));
    $stream .= sprintf("1 0 0 1 462 %.2F Tm (%s) Tj\n", $yPdf(168.0), pdf_escape($docDate));
    $stream .= "ET\n";
    $stream .= sprintf("0.8 w 458 %.2F m 555 %.2F l S\n", $yPdf(171.0), $yPdf(171.0));

    // 3 Left recipient lines with underlines
    $leftLines = [$deptName, $clientLine, $venueLine];
    $lineYs = [184.0, 202.0, 220.0];
    foreach ($lineYs as $idx => $ly) {
        $text = $leftLines[$idx] ?? '';
        if ($text !== '') {
            $stream .= "BT /F2 9.5 Tf\n";
            $stream .= sprintf("1 0 0 1 50 %.2F Tm (%s) Tj\n", $yPdf($ly - 3.0), pdf_escape(mb_substr($text, 0, 52)));
            $stream .= "ET\n";
        }
        $stream .= sprintf("0.8 w 48 %.2F m 255 %.2F l S\n", $yPdf($ly), $yPdf($ly));
    }

    // -----------------------------------------------------------------------
    // 3. Main 5-Column Table (QTY. | UNIT | DESCRIPTION | UNIT COST | TOTAL)
    // -----------------------------------------------------------------------
    $tableLeft = 36.0;
    $tableRight = 576.0; // width = 540
    $colX = [36.0, 120.0, 190.0, 425.0, 500.0, 576.0];
    $tableTop = 262.0;
    $headerBottom = 296.0;
    $bodyBottom = 562.0;
    $totalBottom = 594.0;

    // Outer border & horizontal dividers
    $stream .= "0.9 w\n";
    $stream .= sprintf("%.2F %.2F %.2F %.2F re S\n", $tableLeft, $yPdf($totalBottom), $tableRight - $tableLeft, $totalBottom - $tableTop);
    $stream .= sprintf("%.2F %.2F m %.2F %.2F l S\n", $tableLeft, $yPdf($headerBottom), $tableRight, $yPdf($headerBottom));
    $stream .= sprintf("%.2F %.2F m %.2F %.2F l S\n", $tableLeft, $yPdf($bodyBottom), $tableRight, $yPdf($bodyBottom));

    // Vertical column dividers
    for ($i = 1; $i < count($colX) - 1; $i++) {
        $stream .= sprintf("%.2F %.2F m %.2F %.2F l S\n", $colX[$i], $yPdf($tableTop), $colX[$i], $yPdf($totalBottom));
    }

    // Table Headers
    $stream .= "BT /F2 9.5 Tf\n";
    $stream .= sprintf("1 0 0 1 65 %.2F Tm (QTY.) Tj\n", $yPdf(282.0));
    $stream .= sprintf("1 0 0 1 142 %.2F Tm (UNIT) Tj\n", $yPdf(282.0));
    $stream .= sprintf("1 0 0 1 274 %.2F Tm (DESCRIPTION) Tj\n", $yPdf(282.0));
    $stream .= sprintf("1 0 0 1 437 %.2F Tm (UNIT COST) Tj\n", $yPdf(282.0));
    $stream .= sprintf("1 0 0 1 521 %.2F Tm (TOTAL) Tj\n", $yPdf(282.0));
    $stream .= "ET\n";

    // Table Body Data (from database, never invented)
    $qty = (string) ((int) ($booking['guest_count'] ?? 0));
    $unit = 'PAX';
    $unitCost = (float) ($booking['price_per_head'] ?? 0) > 0
        ? number_format((float) $booking['price_per_head'], 2)
        : '';
    $totalAmount = (float) ($booking['total_amount'] ?? 0) > 0
        ? number_format((float) $booking['total_amount'], 2)
        : '';

    $stream .= "BT /F1 9.5 Tf\n";
    $stream .= sprintf("1 0 0 1 68 %.2F Tm (%s) Tj\n", $yPdf(320.0), pdf_escape($qty));
    $stream .= sprintf("1 0 0 1 144 %.2F Tm (%s) Tj\n", $yPdf(320.0), pdf_escape($unit));
    if ($unitCost !== '') {
        $stream .= sprintf("1 0 0 1 442 %.2F Tm (%s) Tj\n", $yPdf(320.0), pdf_escape($unitCost));
    }
    if ($totalAmount !== '') {
        $stream .= sprintf("1 0 0 1 514 %.2F Tm (%s) Tj\n", $yPdf(320.0), pdf_escape($totalAmount));
    }
    $stream .= "ET\n";

    // Description Column Content
    $descLines = [];
    $descLines[] = 'Ref. No.: ' . (string) ($booking['booking_code'] ?? '');
    if (!empty($booking['package_name'])) {
        $descLines[] = 'Package: ' . $booking['package_name'];
    }
    $descLines[] = 'Event Date: ' . (string) ($booking['event_date'] ?? '') . ' | ' . (string) ($booking['event_time'] ?? '');
    if (!empty($booking['event_venue'])) {
        foreach (pdf_wrap_lines('Venue: ' . $booking['event_venue'], 42) as $vl) {
            $descLines[] = $vl;
        }
    }
    if (!empty($booking['items'])) {
        $descLines[] = 'Selected Viands:';
        foreach ($booking['items'] as $item) {
            foreach (pdf_wrap_lines('  - ' . $item['name'], 42) as $il) {
                $descLines[] = $il;
            }
        }
    }
    if (!empty($booking['special_requests'])) {
        foreach (pdf_wrap_lines('Notes: ' . $booking['special_requests'], 42) as $nl) {
            $descLines[] = $nl;
        }
    }
    if ((float) ($booking['amount_paid'] ?? 0) > 0) {
        $paid = (float) $booking['amount_paid'];
        $bal = max(0.0, (float) ($booking['total_amount'] ?? 0) - $paid);
        $descLines[] = 'Downpayment Paid: PHP ' . number_format($paid, 2);
        $descLines[] = 'Remaining Balance: PHP ' . number_format($bal, 2);
    }

    $descY = 320.0;
    $stream .= "BT /F1 9 Tf\n";
    foreach ($descLines as $dLine) {
        if ($descY > $bodyBottom - 10.0) {
            break;
        }
        $stream .= sprintf("1 0 0 1 198 %.2F Tm (%s) Tj\n", $yPdf($descY), pdf_escape($dLine));
        $descY += 13.5;
    }
    $stream .= "ET\n";

    // TOTAL Footer Row
    $stream .= "BT /F2 9.5 Tf\n";
    $stream .= sprintf("1 0 0 1 292 %.2F Tm (TOTAL) Tj\n", $yPdf(581.0));
    if ($totalAmount !== '') {
        $stream .= sprintf("1 0 0 1 514 %.2F Tm (%s) Tj\n", $yPdf(581.0), pdf_escape($totalAmount));
    }
    $stream .= "ET\n";

    // -----------------------------------------------------------------------
    // 4. Footer Signatories
    // -----------------------------------------------------------------------
    $stream .= "BT /F2 8.5 Tf\n";
    $stream .= sprintf("1 0 0 1 68 %.2F Tm (Preparedby:) Tj\n", $yPdf(666.0));
    $stream .= sprintf("1 0 0 1 102 %.2F Tm (SHERIZ B. FERNANDEZ) Tj\n", $yPdf(680.0));
    $stream .= sprintf("1 0 0 1 102 %.2F Tm (Supervisor) Tj\n", $yPdf(693.0));

    $stream .= "/F2 9.5 Tf\n";
    $stream .= sprintf("1 0 0 1 382 %.2F Tm (Received by:) Tj\n", $yPdf(672.0));
    $stream .= sprintf("1 0 0 1 408 %.2F Tm (Date:) Tj\n", $yPdf(690.0));
    $stream .= "ET\n";

    $stream .= sprintf("0.8 w 452 %.2F m 555 %.2F l S\n", $yPdf(675.0), $yPdf(675.0));
    $stream .= sprintf("0.8 w 452 %.2F m 555 %.2F l S\n", $yPdf(693.0), $yPdf(693.0));

    // -----------------------------------------------------------------------
    // Assemble PDF Objects
    // -----------------------------------------------------------------------
    $objects = [];
    $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";

    $xObjectPart = $hasLogo ? ' /XObject << /Im1 7 0 R >>' : '';
    $objects[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>{$xObjectPart} >> /Contents 6 0 R >>";
    $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
    $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
    $objects[6] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";

    if ($hasLogo) {
        $jpgData = file_get_contents($logoJpgPath);
        $imgInfo = getimagesize($logoJpgPath);
        $w = (int) $imgInfo[0];
        $h = (int) $imgInfo[1];
        $objects[7] = "<< /Type /XObject /Subtype /Image /Width {$w} /Height {$h} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($jpgData) . " >>\nstream\n" . $jpgData . "\nendstream";
    }

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $num => $body) {
        $offsets[$num] = strlen($pdf);
        $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $count = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
    for ($i = 1; $i < $count; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

    return $pdf;
}
