<?php
// Modular Native TCPDF Renderer for Global Hospitals Billing Receipts & Invoices
// Uses DejaVu Sans Unicode font for crisp Indian Rupee (₹) rendering.

function hms_pdf_secret(): string {
    $env = getenv('HMS_RECEIPT_SECRET');
    if ($env && strlen($env) >= 16) return $env;
    // Persistent local key file outside web-exposed JSON
    $keyFile = dirname(__DIR__) . '/migrations/.receipt_key';
    if (is_file($keyFile)) {
        $k = trim((string)file_get_contents($keyFile));
        if (strlen($k) >= 32) return $k;
    }
    $k = bin2hex(random_bytes(32));
    @file_put_contents($keyFile, $k);
    return $k;
}

function hms_verify_token(string $receiptNo, string $status, string $issueDate): string {
    return substr(hash_hmac('sha256', $receiptNo . '|' . strtoupper($status) . '|' . $issueDate, hms_pdf_secret()), 0, 24);
}

function hms_format_inr(float $amount): string {
    $negative = $amount < 0;
    $amount = abs($amount);
    $parts = explode('.', number_format($amount, 2, '.', ''));
    $intPart = $parts[0];
    $decPart = $parts[1];
    $len = strlen($intPart);
    if ($len > 3) {
        $last3 = substr($intPart, -3);
        $rest = substr($intPart, 0, $len - 3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $intPart = $rest . ',' . $last3;
    }
    return ($negative ? '-' : '') . '₹' . $intPart . '.' . $decPart;
}

function hms_inr_to_words(float $amount): string {
    $rupees = (int)floor(abs($amount));
    $paise = (int)round((abs($amount) - $rupees) * 100);
    if ($rupees === 0 && $paise === 0) {
        return 'Indian Rupees Zero Only';
    }
    $ones = [
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
        15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen'
    ];
    $tens = [2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty', 6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'];

    $twoDigits = function (int $n) use ($ones, $tens): string {
        if ($n < 20) return $ones[$n];
        return trim($tens[(int)floor($n / 10)] . ' ' . $ones[$n % 10]);
    };
    $threeDigits = function (int $n) use ($ones, $twoDigits): string {
        $out = '';
        if ($n >= 100) {
            $out .= $ones[(int)floor($n / 100)] . ' Hundred ';
            $n %= 100;
        }
        return trim($out . $twoDigits($n));
    };

    $words = [];
    if ($rupees >= 10000000) {
        $words[] = $twoDigits((int)floor($rupees / 10000000)) . ' Crore';
        $rupees %= 10000000;
    }
    if ($rupees >= 100000) {
        $words[] = $twoDigits((int)floor($rupees / 100000)) . ' Lakh';
        $rupees %= 100000;
    }
    if ($rupees >= 1000) {
        $words[] = $twoDigits((int)floor($rupees / 1000)) . ' Thousand';
        $rupees %= 1000;
    }
    if ($rupees > 0) {
        $words[] = $threeDigits($rupees);
    }

    $result = 'Indian Rupees ' . trim(implode(' ', $words));
    if ($paise > 0) {
        $result .= ' and ' . $twoDigits($paise) . ' Paise';
    }
    return $result . ' Only';
}

function hms_receipt_meta(array $app): array {
    $rawPay = ucfirst(strtolower(trim($app['payment_status'] ?? 'Pending')));
    $rawApp = ucfirst(strtolower(trim($app['approval_status'] ?? 'Pending')));
    $idStr = str_pad((string)(int)$app['ID'], 6, '0', STR_PAD_LEFT);
    $receiptNo = !empty($app['receipt_no']) ? $app['receipt_no'] : ('RCPT-' . $idStr);

    if ($rawPay === 'Cancelled' || ($rawPay !== 'Paid' && $rawPay !== 'Refunded' && ($rawApp === 'Cancelled' || $rawApp === 'Rejected'))) {
        return [
            'status' => 'CANCELLED',
            'title' => 'CONSULTATION INVOICE',
            'badge_rgb' => [220, 38, 38],
            'badge_bg' => [254, 226, 226],
            'watermark' => 'CANCELLED',
            'receipt_no' => $receiptNo,
            'filename' => 'GlobalHospitals-Invoice-' . $idStr . '.pdf',
            'highlight_label' => 'STATUS',
            'is_paid' => false,
        ];
    }
    if ($rawPay === 'Refunded') {
        return [
            'status' => 'REFUNDED',
            'title' => 'REFUND RECEIPT',
            'badge_rgb' => [124, 58, 237],
            'badge_bg' => [243, 232, 255],
            'watermark' => 'REFUNDED',
            'receipt_no' => $receiptNo,
            'filename' => 'GlobalHospitals-Refund-' . $receiptNo . '.pdf',
            'highlight_label' => 'REFUNDED',
            'is_paid' => false,
        ];
    }
    if ($rawPay === 'Partially paid' || $rawPay === 'Partial') {
        return [
            'status' => 'PARTIALLY PAID',
            'title' => 'PARTIAL PAYMENT RECEIPT',
            'badge_rgb' => [37, 99, 235],
            'badge_bg' => [239, 246, 255],
            'watermark' => 'PARTIAL PAYMENT',
            'receipt_no' => $receiptNo,
            'filename' => 'GlobalHospitals-Receipt-' . $receiptNo . '.pdf',
            'highlight_label' => 'BALANCE DUE',
            'is_paid' => false,
        ];
    }
    if ($rawPay === 'Paid') {
        return [
            'status' => 'PAID',
            'title' => 'PAYMENT RECEIPT',
            'badge_rgb' => [21, 128, 61],
            'badge_bg' => [220, 252, 231],
            'watermark' => 'PAID',
            'receipt_no' => $receiptNo,
            'filename' => 'GlobalHospitals-Receipt-' . $receiptNo . '.pdf',
            'highlight_label' => 'TOTAL PAID',
            'is_paid' => true,
        ];
    }
    return [
        'status' => 'PENDING',
        'title' => 'CONSULTATION INVOICE',
        'badge_rgb' => [180, 83, 9],
        'badge_bg' => [254, 243, 199],
        'watermark' => 'PAYMENT PENDING',
        'receipt_no' => $receiptNo,
        'filename' => 'GlobalHospitals-Invoice-' . $idStr . '.pdf',
        'highlight_label' => 'BALANCE DUE',
        'is_paid' => false,
    ];
}

function renderStatusWatermark(TCPDF $pdf, array $meta): void {
    $pdf->SetAlpha(0.045);
    $pdf->StartTransform();
    $pdf->Rotate(35, 105, 150);
    $pdf->SetFont('dejavusans', 'B', 44);
    [$r, $g, $b] = $meta['badge_rgb'];
    $pdf->SetTextColor($r, $g, $b);
    $pdf->SetXY(15, 136);
    $pdf->Cell(180, 24, $meta['watermark'], 0, 0, 'C');
    $pdf->StopTransform();
    $pdf->SetAlpha(1);
}

function renderHospitalHeader(TCPDF $pdf, array $app, array $meta, string $issueDate): float {
    // Full-width Navy Header Banner (210mm wide, 40mm tall)
    $pdf->SetFillColor(15, 41, 77); // #0F294D
    $pdf->Rect(0, 0, 210, 42, 'F');

    // Subtle right teal accent block
    $pdf->SetAlpha(0.28);
    $pdf->SetFillColor(13, 148, 136); // #0D9488
    $pdf->Polygon([148, 0, 210, 0, 210, 42, 128, 42], 'F');
    $pdf->SetAlpha(1);

    // Thin decorative blue + teal divider strip below header
    $pdf->SetFillColor(37, 99, 235);
    $pdf->Rect(0, 42, 140, 2.2, 'F');
    $pdf->SetFillColor(13, 148, 136);
    $pdf->Rect(140, 42, 70, 2.2, 'F');

    // Vector Medical Emblem (Rounded square + white cross + heartbeat line)
    $pdf->SetFillColor(37, 99, 235);
    $pdf->RoundedRect(15, 10.5, 18, 18, 3.8, '1111', 'F');
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Rect(22.3, 14, 3.4, 11, 'F');
    $pdf->Rect(18.5, 17.8, 11, 3.4, 'F');
    $pdf->SetDrawColor(13, 148, 136);
    $pdf->SetLineWidth(0.6);
    $pdf->Line(18.5, 19.5, 21.8, 19.5);
    $pdf->Line(21.8, 19.5, 23.2, 16.5);
    $pdf->Line(23.2, 16.5, 24.8, 22.5);
    $pdf->Line(24.8, 22.5, 26.2, 19.5);
    $pdf->Line(26.2, 19.5, 29.5, 19.5);

    // Left: Hospital Name & Subtitle
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('dejavusans', 'B', 19.5);
    $pdf->SetXY(37, 10.5);
    $pdf->Cell(85, 8.5, 'GLOBAL HOSPITALS', 0, 1, 'L');

    $pdf->SetTextColor(203, 213, 225);
    $pdf->SetFont('dejavusans', '', 8.2);
    $pdf->SetXY(37, 19.5);
    $pdf->Cell(85, 4.5, 'Healthcare Management & Outpatient Services', 0, 1, 'L');
    $pdf->SetXY(37, 24.2);
    $pdf->Cell(85, 4.5, 'Official Computer-Generated Billing Document', 0, 1, 'L');

    // Right: Smart Document Title + Metadata + Status Badge
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('dejavusans', 'B', 13.5);
    $pdf->SetXY(120, 8.5);
    $pdf->Cell(75, 7, $meta['title'], 0, 1, 'R');

    $pdf->SetTextColor(226, 232, 240);
    $pdf->SetFont('dejavusans', '', 8.2);
    $pdf->SetXY(120, 16);
    $pdf->Cell(75, 4.5, 'Ref No: ' . $meta['receipt_no'] . '   |   App ID: #' . (int)$app['ID'], 0, 1, 'R');
    $pdf->SetXY(120, 20.8);
    $pdf->Cell(75, 4.5, 'Issue Date: ' . $issueDate, 0, 1, 'R');

    // Status Pill Badge
    [$br, $bg, $bb] = $meta['badge_rgb'];
    [$bgr, $bgg, $bgb] = $meta['badge_bg'];
    $badgeW = max(28, strlen($meta['status']) * 2.35 + 10);
    $badgeX = 195 - $badgeW;
    $pdf->SetFillColor($bgr, $bgg, $bgb);
    $pdf->SetDrawColor($br, $bg, $bb);
    $pdf->SetLineWidth(0.3);
    $pdf->RoundedRect($badgeX, 27.5, $badgeW, 6.8, 3.2, '1111', 'DF');
    $pdf->SetTextColor($br, $bg, $bb);
    $pdf->SetFont('dejavusans', 'B', 7.8);
    $pdf->SetXY($badgeX, 28.4);
    $pdf->Cell($badgeW, 5, $meta['status'], 0, 0, 'C');

    return 52.0; // Next Y position
}

function renderPatientInformation(TCPDF $pdf, array $app, float $x, float $y, float $w, float $h): void {
    // Card background
    $pdf->SetFillColor(239, 246, 255); // #EFF6FF
    $pdf->SetDrawColor(219, 234, 254);
    $pdf->SetLineWidth(0.35);
    $pdf->RoundedRect($x, $y, $w, $h, 3, '1111', 'DF');

    // Header accent bar inside card
    $pdf->SetFillColor(37, 99, 235);
    $pdf->RoundedRect($x, $y, 2.2, $h, 1, '1001', 'F');

    $pdf->SetTextColor(15, 41, 77);
    $pdf->SetFont('dejavusans', 'B', 9.2);
    $pdf->SetXY($x + 6, $y + 4.5);
    $pdf->Cell($w - 10, 5.5, 'PATIENT INFORMATION', 0, 1, 'L');

    $pdf->SetDrawColor(203, 213, 225);
    $pdf->SetLineWidth(0.2);
    $pdf->Line($x + 6, $y + 11, $x + $w - 5, $y + 11);

    $fullName = trim(($app['fname'] ?? '') . ' ' . ($app['lname'] ?? ''));
    $rows = [
        ['Name', $fullName ?: '—'],
        ['Patient ID', '#' . (int)($app['pid'] ?? 0)],
        ['Gender', !empty($app['gender']) ? $app['gender'] : '—'],
        ['Phone', !empty($app['contact']) ? $app['contact'] : '—'],
        ['Email', !empty($app['email']) ? $app['email'] : '—'],
    ];

    $cy = $y + 14;
    foreach ($rows as [$label, $val]) {
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('dejavusans', '', 8.2);
        $pdf->SetXY($x + 6, $cy);
        $pdf->Cell(22, 5.2, $label, 0, 0, 'L');

        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('dejavusans', 'B', $label === 'Name' ? 9.2 : 8.2);
        $pdf->SetXY($x + 28, $cy);
        $pdf->MultiCell($w - 33, 4.8, (string)$val, 0, 'L', false, 1);
        $cy = max($cy + 6.4, $pdf->GetY() + 1.2);
    }
}

function renderAppointmentInformation(TCPDF $pdf, array $app, float $x, float $y, float $w, float $h): void {
    $pdf->SetFillColor(236, 253, 245); // #ECFDF5
    $pdf->SetDrawColor(204, 251, 241);
    $pdf->SetLineWidth(0.35);
    $pdf->RoundedRect($x, $y, $w, $h, 3, '1111', 'DF');

    $pdf->SetFillColor(13, 148, 136);
    $pdf->RoundedRect($x, $y, 2.2, $h, 1, '1001', 'F');

    $pdf->SetTextColor(15, 41, 77);
    $pdf->SetFont('dejavusans', 'B', 9.2);
    $pdf->SetXY($x + 6, $y + 4.5);
    $pdf->Cell($w - 10, 5.5, 'APPOINTMENT INFORMATION', 0, 1, 'L');

    $pdf->SetDrawColor(167, 243, 208);
    $pdf->SetLineWidth(0.2);
    $pdf->Line($x + 6, $y + 11, $x + $w - 5, $y + 11);

    $dateFormatted = (!empty($app['appdate']) && $app['appdate'] !== '0000-00-00')
        ? date('d M Y', strtotime($app['appdate'])) : '—';
    $timeFormatted = !empty($app['apptime'])
        ? date('h:i A', strtotime($app['apptime'])) : '—';

    $rows = [
        ['App. ID', '#' . (int)($app['ID'] ?? 0)],
        ['Doctor', 'Dr. ' . ($app['doctor'] ?? '—')],
        ['Department', !empty($app['department']) ? $app['department'] : 'General'],
        ['Date', $dateFormatted],
        ['Time', $timeFormatted],
        ['Type', 'Outpatient Consultation'],
    ];

    $cy = $y + 14;
    foreach ($rows as [$label, $val]) {
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('dejavusans', '', 8.2);
        $pdf->SetXY($x + 6, $cy);
        $pdf->Cell(23, 4.9, $label, 0, 0, 'L');

        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('dejavusans', 'B', $label === 'Doctor' ? 9.0 : 8.2);
        $pdf->SetXY($x + 29, $cy);
        $pdf->MultiCell($w - 34, 4.6, (string)$val, 0, 'L', false, 1);
        $cy = max($cy + 5.7, $pdf->GetY() + 0.9);
    }
}

function renderBillingTable(TCPDF $pdf, array $items, float $y): float {
    $x = 15;
    $totalW = 180;

    $pdf->SetTextColor(15, 41, 77);
    $pdf->SetFont('dejavusans', 'B', 10.5);
    $pdf->SetXY($x, $y);
    $pdf->Cell($totalW, 6.5, 'BILLING DETAILS', 0, 1, 'L');
    $y += 8.0;

    // Header bar
    $pdf->SetFillColor(15, 41, 77);
    $pdf->RoundedRect($x, $y, $totalW, 9.5, 2, '1100', 'F');

    $cols = [
        ['label' => 'SL. NO.', 'w' => 18, 'align' => 'C'],
        ['label' => 'SERVICE DESCRIPTION', 'w' => 92, 'align' => 'L'],
        ['label' => 'QTY', 'w' => 16, 'align' => 'C'],
        ['label' => 'UNIT PRICE', 'w' => 27, 'align' => 'R'],
        ['label' => 'AMOUNT', 'w' => 27, 'align' => 'R'],
    ];

    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('dejavusans', 'B', 8.0);
    $cx = $x;
    foreach ($cols as $c) {
        $pdf->SetXY($cx + 1.5, $y + 2.5);
        $pdf->Cell($c['w'] - 3, 5, $c['label'], 0, 0, $c['align']);
        $cx += $c['w'];
    }
    $y += 9.5;

    // Rows
    foreach ($items as $idx => $item) {
        $rowH = 15.0;
        if ($idx % 2 === 1) {
            $pdf->SetFillColor(248, 250, 252);
            $pdf->Rect($x, $y, $totalW, $rowH, 'F');
        } else {
            $pdf->SetFillColor(255, 255, 255);
            $pdf->Rect($x, $y, $totalW, $rowH, 'F');
        }
        $pdf->SetDrawColor(226, 232, 240);
        $pdf->SetLineWidth(0.25);
        $pdf->Line($x, $y + $rowH, $x + $totalW, $y + $rowH);

        // Sl. No.
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('dejavusans', 'B', 8.8);
        $pdf->SetXY($x, $y + 4.8);
        $pdf->Cell(18, 5.5, str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT), 0, 0, 'C');

        // Description
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('dejavusans', 'B', 9.3);
        $pdf->SetXY($x + 19.5, $y + 3.0);
        $pdf->Cell(89, 5, $item['title'], 0, 1, 'L');
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('dejavusans', '', 7.8);
        $pdf->SetXY($x + 19.5, $y + 8.1);
        $pdf->Cell(89, 4.5, $item['subtitle'], 0, 0, 'L');

        // Qty
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('dejavusans', '', 8.8);
        $pdf->SetXY($x + 110, $y + 4.8);
        $pdf->Cell(16, 5.5, (string)$item['qty'], 0, 0, 'C');

        // Unit Price
        $pdf->SetXY($x + 126, $y + 4.8);
        $pdf->Cell(25.5, 5.5, hms_format_inr((float)$item['unit_price']), 0, 0, 'R');

        // Amount
        $pdf->SetFont('dejavusans', 'B', 9.0);
        $pdf->SetXY($x + 153, $y + 4.8);
        $pdf->Cell(25.5, 5.5, hms_format_inr((float)$item['amount']), 0, 0, 'R');

        $y += $rowH;
    }

    // Outer subtle border around table body
    $tableTop = $y - (count($items) * 15.0) - 9.5;
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->SetLineWidth(0.35);
    $pdf->RoundedRect($x, $tableTop, $totalW, $y - $tableTop, 2, '1111', 'D');

    return $y + 8.0;
}

function renderPaymentSummary(TCPDF $pdf, array $app, array $meta, float $subtotal, float $paidAmt, float $balance, float $y): float {
    $leftW = 92;
    $rightX = 113;
    $rightW = 82;
    $cardH = 49.0;

    // LEFT: Payment Information Card
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->SetLineWidth(0.3);
    $pdf->RoundedRect(15, $y, $leftW, $cardH, 3, '1111', 'DF');

    $pdf->SetTextColor(15, 41, 77);
    $pdf->SetFont('dejavusans', 'B', 9.0);
    $pdf->SetXY(20, $y + 4.5);
    $pdf->Cell($leftW - 10, 5, 'PAYMENT INFORMATION', 0, 1, 'L');
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->Line(20, $y + 10.5, 15 + $leftW - 5, $y + 10.5);

    $payDate = !empty($app['payment_date']) ? date('d M Y, h:i A', strtotime($app['payment_date'])) : '—';
    $payMethod = !empty($app['payment_method']) ? $app['payment_method'] : ($meta['is_paid'] ? 'Recorded' : 'Awaiting Payment');
    $pRows = [
        ['Payment Status', $meta['status']],
        ['Payment Method', $payMethod],
        ['Payment Date', $payDate],
        ['Reference No.', $meta['receipt_no']],
    ];
    $py = $y + 14;
    foreach ($pRows as [$lbl, $val]) {
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('dejavusans', '', 8.0);
        $pdf->SetXY(20, $py);
        $pdf->Cell(28, 5, $lbl, 0, 0, 'L');

        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('dejavusans', 'B', 8.2);
        $pdf->SetXY(48, $py);
        $pdf->Cell($leftW - 38, 5, (string)$val, 0, 0, 'L');
        $py += 6.2;
    }

    // Amount in Words box inside Left Card bottom
    $pdf->SetFillColor(239, 246, 255);
    $pdf->RoundedRect(20, $y + 39.2, $leftW - 10, 7.5, 1.5, '1111', 'F');
    $pdf->SetTextColor(37, 99, 235);
    $pdf->SetFont('dejavusans', 'B', 6.8);
    $pdf->SetXY(22, $y + 40.5);
    $pdf->Cell($leftW - 14, 5, hms_inr_to_words($subtotal), 0, 0, 'L');

    // RIGHT: Bill Summary Card
    $pdf->SetFillColor(255, 255, 255);
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->RoundedRect($rightX, $y, $rightW, $cardH, 3, '1111', 'DF');

    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('dejavusans', '', 8.4);
    $pdf->SetXY($rightX + 5, $y + 5.5);
    $pdf->Cell(38, 5, 'Subtotal', 0, 0, 'L');
    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetFont('dejavusans', 'B', 8.8);
    $pdf->Cell(34, 5, hms_format_inr($subtotal), 0, 1, 'R');

    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('dejavusans', '', 8.4);
    $pdf->SetXY($rightX + 5, $y + 12.2);
    $pdf->Cell(38, 5, 'Amount Paid', 0, 0, 'L');
    $pdf->SetTextColor(21, 128, 61);
    $pdf->SetFont('dejavusans', 'B', 8.8);
    $pdf->Cell(34, 5, hms_format_inr($paidAmt), 0, 1, 'R');

    // Grand Total Navy Bar
    $pdf->SetFillColor(15, 41, 77);
    $pdf->RoundedRect($rightX + 4, $y + 20.0, $rightW - 8, 12.0, 2, '1111', 'F');
    $pdf->SetTextColor(203, 213, 225);
    $pdf->SetFont('dejavusans', 'B', 7.8);
    $pdf->SetXY($rightX + 8, $y + 23.2);
    $pdf->Cell(28, 5.5, 'GRAND TOTAL', 0, 0, 'L');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('dejavusans', 'B', 13.5);
    $pdf->SetXY($rightX + 34, $y + 22.0);
    $pdf->Cell(40, 8, hms_format_inr($subtotal), 0, 0, 'R');

    // Highlighted Bottom Strip: Balance Due (Amber) or Total Paid (Green) or Cancelled (Red)
    [$hr, $hg, $hb] = $meta['badge_rgb'];
    [$hbr, $hbg, $hbb] = $meta['badge_bg'];
    $pdf->SetFillColor($hbr, $hbg, $hbb);
    $pdf->RoundedRect($rightX + 4, $y + 34.5, $rightW - 8, 10.5, 2, '1111', 'F');
    $pdf->SetTextColor($hr, $hg, $hb);
    $pdf->SetFont('dejavusans', 'B', 8.0);
    $pdf->SetXY($rightX + 8, $y + 37.3);
    $pdf->Cell(32, 5, $meta['highlight_label'], 0, 0, 'L');
    $pdf->SetFont('dejavusans', 'B', 11.2);
    $pdf->SetXY($rightX + 38, $y + 36.2);
    $bottomVal = $meta['is_paid'] ? $paidAmt : ($meta['status'] === 'CANCELLED' ? 0.0 : $balance);
    $bottomText = $meta['status'] === 'CANCELLED' ? 'CANCELLED' : hms_format_inr($bottomVal);
    $pdf->Cell(36, 7, $bottomText, 0, 0, 'R');

    return $y + $cardH + 8.0;
}

function renderPrescriptionSummary(TCPDF $pdf, ?array $pres, float $y): float {
    if (!$pres) return $y;
    $x = 15; $w = 180; $h = 26.0;
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(204, 251, 241);
    $pdf->RoundedRect($x, $y, $w, $h, 3, '1111', 'DF');
    $pdf->SetFillColor(13, 148, 136);
    $pdf->RoundedRect($x, $y, 2.2, $h, 1, '1001', 'F');

    $pdf->SetTextColor(13, 148, 136);
    $pdf->SetFont('dejavusans', 'B', 8.8);
    $pdf->SetXY($x + 6, $y + 3.0);
    $pdf->Cell($w - 12, 4.8, 'CONSULTATION PRESCRIPTION SUMMARY', 0, 1, 'L');

    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetFont('dejavusans', '', 7.8);
    $diag = trim((string)($pres['diagnosis'] ?: $pres['disease'] ?: '—'));
    $rx = trim((string)($pres['prescription'] ?: '—'));
    if (strlen($rx) > 165) $rx = substr($rx, 0, 162) . '...';

    $pdf->SetXY($x + 6, $y + 8.8);
    $pdf->MultiCell($w - 12, 4.3, "Diagnosis: " . $diag . "   |   Allergies: " . ($pres['allergy'] ?: 'None') . "\nPrescription: " . $rx, 0, 'L');
    return $y + $h + 5.0;
}

function renderVerificationQR(TCPDF $pdf, string $verifyUrl, float $x, float $y): void {
    $style = [
        'border' => 0,
        'vpadding' => 1,
        'hpadding' => 1,
        'fgcolor' => [15, 41, 77],
        'bgcolor' => [255, 255, 255],
    ];
    $pdf->write2DBarcode($verifyUrl, 'QRCODE,M', $x, $y, 22, 22, $style, 'N');
}

function renderSignatureSection(TCPDF $pdf, array $meta, string $verifyUrl, float $y): void {
    // Keep signature + QR cleanly above the footer line (266mm) with generous breathing room
    $sigY = min(max($y, 233.0), 236.0);

    // Left: QR Verification + Metadata
    renderVerificationQR($pdf, $verifyUrl, 15, $sigY);
    $pdf->SetTextColor(15, 41, 77);
    $pdf->SetFont('dejavusans', 'B', 7.8);
    $pdf->SetXY(40, $sigY + 2.5);
    $pdf->Cell(70, 4.5, 'Scan to Verify Document', 0, 1, 'L');
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('dejavusans', '', 7.2);
    $pdf->SetXY(40, $sigY + 7.0);
    $pdf->Cell(75, 4.0, 'Ref: ' . $meta['receipt_no'] . '  |  Status: ' . $meta['status'], 0, 1, 'L');
    $pdf->SetXY(40, $sigY + 11.0);
    $pdf->Cell(75, 4.0, 'Generated: ' . date('d M Y, h:i A'), 0, 1, 'L');
    $pdf->SetXY(40, $sigY + 15.0);
    $pdf->Cell(75, 4.0, 'Computer-generated official document.', 0, 1, 'L');

    // Right: Authorized Signatory
    $pdf->SetDrawColor(148, 163, 184);
    $pdf->SetLineWidth(0.35);
    $pdf->Line(132, $sigY + 14.5, 195, $sigY + 14.5);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetFont('dejavusans', 'B', 8.5);
    $pdf->SetXY(132, $sigY + 16.0);
    $pdf->Cell(63, 4.5, 'Authorized Signatory', 0, 1, 'C');
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('dejavusans', '', 7.5);
    $pdf->SetXY(132, $sigY + 20.2);
    $pdf->Cell(63, 4.0, 'Global Hospitals Billing Desk', 0, 1, 'C');
}

function renderHospitalFooter(TCPDF $pdf, array $meta): void {
    $fy = 266.0;
    $pdf->SetDrawColor(37, 99, 235);
    $pdf->SetLineWidth(0.5);
    $pdf->Line(15, $fy, 195, $fy);

    $pdf->SetTextColor(15, 41, 77);
    $pdf->SetFont('dejavusans', 'B', 8.8);
    $pdf->SetXY(15, $fy + 3.0);
    $pdf->Cell(180, 4.8, 'Thank you for choosing Global Hospitals. We wish you good health and well-being.', 0, 1, 'C');

    $pdf->SetTextColor(100, 116, 139);
    $pdf->SetFont('dejavusans', '', 7.4);
    $pdf->SetXY(15, $fy + 8.5);
    $pdf->Cell(180, 4.0, 'Global Hospitals Main Campus  •  Document Reference: ' . $meta['receipt_no'] . '  •  Page 1 of 1', 0, 1, 'C');
}
