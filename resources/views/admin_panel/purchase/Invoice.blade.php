<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Tax Invoice - {{ $purchase->invoice_no }}</title>
    <!-- Bootstrap 5 CSS -->
    <link href="{{ asset('assets/vendors/bootstrap5/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendors/font-awesome/css/all.min.css') }}" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background-color: #f1f5f9;
            color: #000000;
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            font-size: 9px;
            line-height: 1.3;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Action bar */
        .action-bar {
            background: #ffffff;
            border-bottom: 1px solid #cbd5e1;
            padding: 10px 20px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .action-bar .btn {
            font-size: 12px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 6px;
        }

        /* Invoice Sheet (Landscape A4) */
        .invoice-sheet {
            max-width: 297mm;
            min-height: 210mm;
            margin: 15px auto 30px auto;
            background: #ffffff;
            padding: 18px 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border-radius: 4px;
            position: relative;
        }

        /* Header Layout */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }

        .header-qr {
            width: 85px;
            text-align: left;
        }

        .header-center-info {
            flex: 1;
            text-align: center;
            padding: 0 10px;
        }

        .vendor-title {
            font-size: 15px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
            color: #000;
        }

        .vendor-ntn {
            font-size: 9.5px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .vendor-address {
            font-size: 8.5px;
            line-height: 1.3;
            color: #111;
        }

        .header-right {
            width: 140px;
            text-align: right;
        }

        .page-inv-info {
            font-size: 8.5px;
            font-weight: 800;
            margin-bottom: 6px;
        }

        /* FBR Digital Invoicing Badge */
        .fbr-badge-box {
            display: inline-block;
            border: 1.5px solid #005691;
            border-radius: 6px;
            overflow: hidden;
            text-align: center;
            width: 105px;
            background: #fff;
        }

        .fbr-top-text {
            color: #005691;
            font-weight: 900;
            font-size: 11px;
            letter-spacing: 1px;
            padding: 2px 0 0 0;
            line-height: 1;
        }

        .fbr-bottom-bar {
            background-color: #005691;
            color: #ffffff;
            font-size: 8px;
            font-weight: 900;
            padding: 3px 2px;
            text-transform: uppercase;
            line-height: 1.1;
        }

        /* Main Document Title */
        .doc-title-row {
            text-align: center;
            margin: 8px 0 2px 0;
            position: relative;
        }

        .sales-tax-title {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 4px;
            text-transform: uppercase;
            display: inline-block;
        }

        .copy-type-lbl {
            position: absolute;
            right: 0;
            bottom: 0;
            font-size: 9px;
            font-weight: 700;
        }

        /* 3-Column Metadata Table */
        .meta-section {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
            margin-top: 6px;
            margin-bottom: 8px;
        }

        .meta-section td {
            vertical-align: top;
            padding: 1.5px 6px;
            line-height: 1.35;
        }

        .meta-col-1 { width: 33%; }
        .meta-col-2 { width: 33%; }
        .meta-col-3 { width: 34%; }

        .meta-lbl {
            font-weight: 800;
            display: inline-block;
            min-width: 95px;
        }

        .meta-val {
            font-weight: 700;
        }

        /* FBR Barcode Simulation */
        .barcode-box {
            margin: 4px 0;
            font-family: 'Courier New', Courier, monospace;
            font-size: 9px;
            letter-spacing: -1px;
            height: 22px;
            display: flex;
            align-items: center;
            overflow: hidden;
        }

        /* Items Table */
        .table-items-wrapper {
            margin-top: 6px;
        }

        .schedule-header {
            font-weight: 900;
            font-size: 9px;
            text-decoration: underline;
            margin-bottom: 2px;
        }

        .fbr-items-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 8.5px;
            color: #000;
            word-break: break-word;
        }

        .fbr-items-table th, 
        .fbr-items-table td {
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
            padding: 3px 3px;
            vertical-align: middle;
            line-height: 1.25;
        }

        .fbr-items-table thead th {
            font-weight: 800;
            text-align: center;
            background: #ffffff;
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
        }

        .fbr-items-table tbody td {
            border-top: none;
            border-bottom: none;
            padding-top: 2px;
            padding-bottom: 2px;
        }

        .fbr-items-table tbody tr:first-child td {
            padding-top: 4px;
        }

        .fbr-items-table tbody tr:last-child td {
            padding-bottom: 6px;
            border-bottom: 1.5px solid #000;
        }

        .fbr-items-table tfoot td {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            font-weight: 800;
            padding: 3px 3px;
        }

        .text-start { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-end { text-align: right !important; font-variant-numeric: tabular-nums; }

        /* Summary Calculations Rows */
        .summary-lines-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
            margin-top: 4px;
        }

        .summary-lines-table td {
            padding: 1.5px 4px;
            vertical-align: middle;
        }

        .summary-lines-table .sum-lbl-col {
            font-weight: 800;
            text-align: left;
        }

        .summary-lines-table .sum-val-col {
            width: 120px;
            text-align: right;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
        }

        .summary-lines-table .final-words-row td {
            border-top: 1.5px solid #000;
            border-bottom: 1.5px solid #000;
            font-weight: 900;
            font-size: 9px;
            padding: 3.5px 4px;
        }

        /* Footer Weight & Certificate Section */
        .footer-details-grid {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-top: 10px;
            font-size: 8.5px;
        }

        .footer-weight-col {
            width: 160px;
        }

        .footer-weight-col table {
            width: 100%;
            border-collapse: collapse;
        }

        .footer-weight-col td {
            padding: 1px 0;
            font-weight: 800;
        }

        .footer-notes-col {
            flex: 1;
            text-align: center;
            padding: 0 20px;
            font-weight: 700;
            color: #111;
        }

        .footer-notes-col div {
            margin-bottom: 6px;
        }

        /* Print Media Overrides */
        @media print {
            @page {
                size: A4 landscape;
                margin: 5mm 6mm;
            }

            body {
                background: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 8.5px !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .action-bar, .no-print {
                display: none !important;
            }

            .invoice-sheet {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>

<body>

@php
    // Number to words helper for invoice
    if (!function_exists('_purchaseNumToWordsInternal')) {
        function _purchaseNumToWordsInternal($number) {
            $hyphen      = ' ';
            $conjunction = ' ';
            $separator   = ' ';
            $dictionary  = array(
                0                   => 'ZERO',
                1                   => 'ONE',
                2                   => 'TWO',
                3                   => 'THREE',
                4                   => 'FOUR',
                5                   => 'FIVE',
                6                   => 'SIX',
                7                   => 'SEVEN',
                8                   => 'EIGHT',
                9                   => 'NINE',
                10                  => 'TEN',
                11                  => 'ELEVEN',
                12                  => 'TWELVE',
                13                  => 'THIRTEEN',
                14                  => 'FOURTEEN',
                15                  => 'FIFTEEN',
                16                  => 'SIXTEEN',
                17                  => 'SEVENTEEN',
                18                  => 'EIGHTEEN',
                19                  => 'NINETEEN',
                20                  => 'TWENTY',
                30                  => 'THIRTY',
                40                  => 'FORTY',
                50                  => 'FIFTY',
                60                  => 'SIXTY',
                70                  => 'SEVENTY',
                80                  => 'EIGHTY',
                90                  => 'NINETY',
                100                 => 'HUNDRED',
                1000                => 'THOUSAND',
                1000000             => 'MILLION',
                1000000000          => 'BILLION',
            );

            if (!is_numeric($number)) return '';
            $number = (int)$number;

            switch (true) {
                case $number < 21:
                    return $dictionary[$number];
                case $number < 100:
                    $tens  = ((int) ($number / 10)) * 10;
                    $units = $number % 10;
                    return $dictionary[$tens] . ($units ? $hyphen . $dictionary[$units] : '');
                case $number < 1000:
                    $hundreds  = (int)($number / 100);
                    $remainder = $number % 100;
                    $str = $dictionary[$hundreds] . ' ' . $dictionary[100];
                    if ($remainder) {
                        $str .= $conjunction . _purchaseNumToWordsInternal($remainder);
                    }
                    return $str;
                default:
                    $baseUnit     = pow(1000, floor(log($number, 1000)));
                    $numBaseUnits = (int) ($number / $baseUnit);
                    $remainder    = $number % $baseUnit;
                    $str = _purchaseNumToWordsInternal($numBaseUnits) . ' ' . $dictionary[$baseUnit];
                    if ($remainder) {
                        $str .= ($remainder < 100 ? $conjunction : $separator) . _purchaseNumToWordsInternal($remainder);
                    }
                    return $str;
            }
        }
    }

    if (!function_exists('purchaseNumberToWords')) {
        function purchaseNumberToWords($number) {
            if (!is_numeric($number)) return '';
            if ($number < 0) return 'NEGATIVE ' . purchaseNumberToWords(abs($number));

            $fraction = null;
            if (strpos((string)$number, '.') !== false) {
                list($number, $fraction) = explode('.', (string)$number);
            }

            $string = _purchaseNumToWordsInternal((int)$number);

            if (null !== $fraction && is_numeric($fraction) && (int)$fraction > 0) {
                $paisas = (int)substr(str_pad($fraction, 2, '0'), 0, 2);
                $string .= ' AND PAISAS ' . _purchaseNumToWordsInternal($paisas) . ' ONLY';
            } else {
                $string .= ' ONLY';
            }

            return $string;
        }
    }

    $buyerName = \App\Models\Setting::get('company_name', 'Jamal & Brothers');
    $buyerAddress = \App\Models\Setting::get('company_address', '');
    $buyerCity = \App\Models\Setting::get('company_city', '');
    $buyerPhone = \App\Models\Setting::get('company_phone', '');
    $buyerCell = \App\Models\Setting::get('company_cell', '');
    $buyerCnic = \App\Models\Setting::get('company_cnic', '');
    $buyerNtn = \App\Models\Setting::get('company_ntn', '');
    $buyerStrn = \App\Models\Setting::get('company_strn', '');

    $vendorName = $purchase->vendor->name ?? 'Supplier';
    $vendorNtn = $purchase->vendor->ntn_number ?? '';
    $vendorAddress = $purchase->vendor->address ?? '';
    $vendorCity = $purchase->vendor->city ?? '';
    $vendorArea = $purchase->vendor->area ?? '';
    $vendorStreet = trim(implode(', ', array_filter([$vendorAddress, $vendorArea])));
    $vendorPhone = $purchase->vendor->phone ?? ($purchase->vendor->mobile ?? '');
    $vendorCnic = $purchase->vendor->cnic ?? '';
    $vendorStrn = $purchase->vendor->strn_number ?? '';

    // FBR Invoice Number from purchase record
    $fbrInvNo = $purchase->fbr_invoice_number ?? null;

    $purchaseDateFormatted = \Carbon\Carbon::parse($purchase->purchase_date)->format('d.m.Y');
    $invNumber = $purchase->invoice_no ?: ('PUR-' . str_pad($purchase->id, 3, '0', STR_PAD_LEFT));
    $plantWarehouse = $purchase->warehouse->warehouse_name ?? ($purchase->branch->name ?? '');
    $poNumber = $purchase->purchase_order_no ?: '';

    // Sums
    $totQty = 0;
    $totCartons = 0;
    $totRetailVal = 0;
    $totTradeVal = 0;
    $totDiscVal = 0;
    $totValAfterDisc = 0;
    $totStRetail = 0;
    $totStTrade = 0;
    $totLineTotal = 0;
    $totNetWeight = 0;
    $totGrossWeight = 0;

    $parseWeightGrams = function (?string $sizeStr): float {
        $raw = strtolower(trim((string) $sizeStr));
        if ($raw === '' || $raw === '-') {
            return 0.0;
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(kg|kgs|kilogram|kilograms|gm|gms|grm|grms|g|gram|grams|mg|milligram|milligrams|ton|tons|tonne|tonnes|t)$/i', $raw, $m)) {
            $num = (float) $m[1];
            $u = strtolower($m[2]);
            if ($num <= 0) return 0.0;
            if (in_array($u, ['kg', 'kgs', 'kilogram', 'kilograms'], true)) return $num * 1000.0;
            if (in_array($u, ['ton', 'tons', 'tonne', 'tonnes', 't'], true)) return $num * 1000000.0;
            if (in_array($u, ['mg', 'milligram', 'milligrams'], true)) return $num / 1000.0;
            return $num;
        }
        if (preg_match('/^(\d+(?:\.\d+)?)$/', $raw, $m)) {
            $num = (float) $m[1];
            return $num > 0 ? $num : 0.0;
        }
        return 0.0;
    };

    $extractNameWeightGrams = function (?string $nameStr) use ($parseWeightGrams): float {
        $str = trim((string) $nameStr);
        if ($str === '') return 0.0;
        if (preg_match('/(\d+(?:\.\d+)?)\s*(kilograms|kilogram|kgs|kg|grams|gram|grms|grm|gms|gm|milligrams|milligram|mg)(?=x\d|[^a-z]|$)/i', $str, $m)) {
            return $parseWeightGrams($m[1] . $m[2]);
        }
        return 0.0;
    };

    $resolveItemNetWeightKg = function ($it, float $tPieces) use ($parseWeightGrams, $extractNameWeightGrams): float {
        $rawU = strtolower(trim($it->unit ?? ''));
        if (in_array($rawU, ['kg', 'kgs', 'kilogram', 'kilograms'], true)) {
            return max(0.0, (float) $it->qty);
        }
        if (in_array($rawU, ['gm', 'gms', 'grm', 'grms', 'g', 'gram', 'grams'], true)) {
            return max(0.0, ((float) $it->qty) / 1000.0);
        }

        $snapSize = '';
        $snapWpp = 0.0;
        $vName = '';
        $rawColor = $it->color ?? null;
        if (!empty($rawColor)) {
            $decoded = null;
            if (is_string($rawColor)) {
                $b64 = base64_decode($rawColor, true);
                if ($b64 !== false) {
                    $decoded = json_decode($b64, true);
                }
                if (!is_array($decoded)) {
                    $decoded = json_decode($rawColor, true);
                }
            } elseif (is_array($rawColor)) {
                $decoded = $rawColor;
            }
            if (is_array($decoded)) {
                $snapSize = trim((string)($decoded['size'] ?? ''));
                $snapWpp = (float)($decoded['weight_per_piece'] ?? 0);
                $vName = trim((string)($decoded['name'] ?? ($decoded['variant_name'] ?? '')));
            }
        }

        $liveSize = '';
        $liveVarWpp = 0.0;
        if (!empty($it->product->color)) {
            $prodVars = json_decode($it->product->color, true);
            if (is_array($prodVars)) {
                $matchedVar = null;
                if ($vName !== '') {
                    foreach ($prodVars as $pv) {
                        if (is_array($pv) && strcasecmp(trim((string)($pv['name'] ?? '')), $vName) === 0) {
                            $matchedVar = $pv;
                            break;
                        }
                    }
                }
                if (!$matchedVar) {
                    $matchedVar = collect($prodVars)->firstWhere('is_base_variant', 1) ?? ($prodVars[0] ?? null);
                }
                if (is_array($matchedVar)) {
                    $liveSize = trim((string)($matchedVar['size'] ?? ''));
                    if (!empty($matchedVar['weight_per_piece'])) {
                        $liveVarWpp = (float)$matchedVar['weight_per_piece'];
                    }
                }
            }
        }

        $isWeightMode = in_array($it->size_mode ?? ($it->product->size_mode ?? ''), ['by_kg', 'by_gm', 'by_ton'], true);
        $liveSizeGrams = !$isWeightMode ? $parseWeightGrams($liveSize) : 0.0;
        $snapSizeGrams = !$isWeightMode ? $parseWeightGrams($snapSize) : 0.0;
        $nameGrams = !$isWeightMode ? $extractNameWeightGrams($vName . ' ' . ($it->product->item_name ?? '')) : 0.0;
        $prodWpp = (float)($it->product->weight_per_piece ?? 0);

        $wPerPiece = 0.0;
        if ($liveSizeGrams > 0) {
            $wPerPiece = $liveSizeGrams;
        } elseif ($snapSizeGrams > 0) {
            $wPerPiece = $snapSizeGrams;
        } elseif ($liveVarWpp > 0 && !(abs($liveVarWpp - 1000.0) < 0.0001 && $nameGrams > 0)) {
            $wPerPiece = $liveVarWpp;
        } elseif ($prodWpp > 0 && !(abs($prodWpp - 1000.0) < 0.0001 && $nameGrams > 0)) {
            $wPerPiece = $prodWpp;
        } elseif ($nameGrams > 0) {
            $wPerPiece = $nameGrams;
        } else {
            $wPerPiece = $snapWpp;
        }

        if ($wPerPiece <= 0 || $tPieces <= 0) {
            return 0.0;
        }
        return ($tPieces * $wPerPiece) / 1000.0;
    };

    $formatKgToKgGm = function (float $kg): string {
        $totalGrams = (int) round($kg * 1000);
        if ($totalGrams <= 0) {
            return '0 GM';
        }
        $wholeKg = intdiv($totalGrams, 1000);
        $remGm = $totalGrams % 1000;
        if ($wholeKg > 0 && $remGm > 0) {
            return $wholeKg . ' KG ' . $remGm . ' GM';
        }
        if ($wholeKg > 0) {
            return $wholeKg . ' KG';
        }
        return $remGm . ' GM';
    };

    foreach ($purchase->items as $it) {
        $ppb = (float)($it->pieces_per_box > 0 ? $it->pieces_per_box : ($it->product->pieces_per_box ?? 1));
        if ($ppb <= 0) $ppb = 1;

        $rawU = strtolower(trim($it->unit ?? ''));
        $isPiece = in_array($rawU, ['pcs', 'pc', 'piece']);
        $isCtn = in_array($rawU, ['carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl']) || (!$isPiece && in_array($it->size_mode, ['by_cartons', 'by_bandal']));

        if ($isCtn) {
            if ($it->boxes_qty > 0 || $it->loose_qty > 0) {
                $b = (int) $it->boxes_qty;
                $l = (int) $it->loose_qty;
            } else {
                [$b, $l] = \App\Http\Controllers\PurchaseController::parseCartonQty($it->qty);
            }
            $tPieces = ($b * $ppb) + $l;
            $cCount = $b + ($l / $ppb);
        } elseif ($isPiece) {
            $tPieces = (float)$it->qty;
            $cCount = $ppb > 1 ? ($tPieces / $ppb) : 0;
        } else {
            $tPieces = (float)$it->qty;
            $cCount = $ppb > 1 ? ($tPieces / $ppb) : 0;
        }

        $rV = (float)($it->retail_value ?: (($it->retail_price ?: ($it->product->retail_price ?? 0)) * $tPieces));
        $tV = (float)($it->trade_value ?: ($it->price * (float)$it->qty));
        $dV = (float)($it->item_discount ?? 0);
        $vAd = (float)($it->value_after_discount ?: max(0, $tV - $dV));
        $sTr = (float)($it->sales_tax_on_retail ?? 0);
        $sTt = (float)($it->sales_tax_on_trade ?? 0);
        $lTot = (float)$it->line_total;

        $totQty += $tPieces;
        $totCartons += $cCount;
        $totRetailVal += $rV;
        $totTradeVal += $tV;
        $totDiscVal += $dV;
        $totValAfterDisc += $vAd;
        $totStRetail += $sTr;
        $totStTrade += $sTt;
        $totLineTotal += $lTot;

        $netW = $resolveItemNetWeightKg($it, (float)$tPieces);
        $totNetWeight += $netW;
        $totGrossWeight += $netW;
    }

    $wordsAmount = purchaseNumberToWords($purchase->net_amount);
@endphp

    <!-- Top Sticky Action Bar (Hidden in Print) -->
    <div class="action-bar no-print">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-dark text-white fw-bold px-2 py-1" style="font-size: 0.8rem;">Invoice #{{ $purchase->invoice_no }}</span>
                <span class="text-muted small">Sales Tax Invoice (FBR Format)</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('purchase.edit', $purchase->id) }}" class="btn btn-warning btn-sm text-dark">
                    <i class="fas fa-edit me-1"></i> Edit Purchase
                </a>
                <button onclick="window.print()" class="btn btn-primary btn-sm">
                    <i class="fas fa-print me-1"></i> Print Invoice
                </button>
                <a href="{{ route('Purchase.home') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
    </div>

    <!-- Main Invoice Sheet -->
    <div class="invoice-sheet">

        <!-- 1. Header Section -->
        <div class="header-container">
            <!-- Left: QR Code -->
            <div class="header-qr">
                <svg width="78" height="78" viewBox="0 0 100 100" fill="#000" xmlns="http://www.w3.org/2000/svg">
                    <!-- Clean Vector QR Code Representation -->
                    <rect width="100" height="100" fill="#fff" />
                    <!-- Top-Left Target -->
                    <rect x="5" y="5" width="30" height="30" fill="#000"/>
                    <rect x="10" y="10" width="20" height="20" fill="#fff"/>
                    <rect x="15" y="15" width="10" height="10" fill="#000"/>
                    <!-- Top-Right Target -->
                    <rect x="65" y="5" width="30" height="30" fill="#000"/>
                    <rect x="70" y="10" width="20" height="20" fill="#fff"/>
                    <rect x="75" y="15" width="10" height="10" fill="#000"/>
                    <!-- Bottom-Left Target -->
                    <rect x="5" y="65" width="30" height="30" fill="#000"/>
                    <rect x="10" y="70" width="20" height="20" fill="#fff"/>
                    <rect x="15" y="75" width="10" height="10" fill="#000"/>
                    <!-- Random QR Pattern Matrix Blocks -->
                    <rect x="42" y="8" width="6" height="6" fill="#000"/>
                    <rect x="52" y="8" width="6" height="6" fill="#000"/>
                    <rect x="42" y="20" width="6" height="12" fill="#000"/>
                    <rect x="52" y="26" width="6" height="6" fill="#000"/>
                    <rect x="10" y="42" width="6" height="6" fill="#000"/>
                    <rect x="22" y="42" width="12" height="6" fill="#000"/>
                    <rect x="8" y="52" width="12" height="6" fill="#000"/>
                    <rect x="26" y="52" width="6" height="6" fill="#000"/>
                    <rect x="42" y="42" width="6" height="6" fill="#000"/>
                    <rect x="52" y="42" width="12" height="6" fill="#000"/>
                    <rect x="70" y="42" width="6" height="12" fill="#000"/>
                    <rect x="82" y="42" width="10" height="6" fill="#000"/>
                    <rect x="42" y="54" width="12" height="6" fill="#000"/>
                    <rect x="60" y="54" width="6" height="6" fill="#000"/>
                    <rect x="82" y="54" width="10" height="6" fill="#000"/>
                    <rect x="42" y="66" width="6" height="12" fill="#000"/>
                    <rect x="54" y="72" width="12" height="6" fill="#000"/>
                    <rect x="72" y="66" width="6" height="6" fill="#000"/>
                    <rect x="84" y="66" width="8" height="12" fill="#000"/>
                    <rect x="42" y="84" width="12" height="8" fill="#000"/>
                    <rect x="60" y="84" width="18" height="8" fill="#000"/>
                    <rect x="84" y="84" width="8" height="8" fill="#000"/>
                </svg>
            </div>

            <!-- Center: Vendor Header Info -->
            <div class="header-center-info">
                <div class="vendor-title">{{ $vendorName }}</div>
                @if(!empty($vendorNtn))
                    <div class="vendor-ntn">National Tax No. {{ $vendorNtn }}</div>
                @endif
                @if(!empty($vendorAddress))
                    <div class="vendor-address">
                        {{ $vendorAddress }}
                        @if(!empty($vendorPhone))<br>Tel: {{ $vendorPhone }}@endif
                    </div>
                @elseif(!empty($vendorPhone))
                    <div class="vendor-address">Tel: {{ $vendorPhone }}</div>
                @endif
            </div>

            <!-- Right: Page & Invoice Info -->
            <div class="header-right">
                <div class="page-inv-info">
                    Invoice: {{ $invNumber }}
                </div>
                @if(!empty($fbrInvNo))
                    <div class="fbr-badge-box">
                        <div class="fbr-top-text">FBR</div>
                        <div class="fbr-bottom-bar">DIGITAL<br><span style="font-size: 6.5px; font-weight: normal; letter-spacing: 0.2px;">INVOICING SYSTEM</span></div>
                    </div>
                @endif
            </div>
        </div>

        <!-- 2. Main Title -->
        <div class="doc-title-row">
            <span class="sales-tax-title">S A L E S &nbsp; T A X &nbsp; I N V O I C E</span>
            <span class="copy-type-lbl">Customer Copy</span>
        </div>

        <!-- 3. Metadata Section (3 Columns) -->
        <table class="meta-section">
            <tr>
                <!-- Column 1: Buyer Info -->
                <td class="meta-col-1">
                    @if(!empty($fbrInvNo))
                        <div><span class="meta-lbl">FBR Invoice Number:</span> <span class="meta-val">{{ $fbrInvNo }}</span></div>
                    @endif
                    <div><span class="meta-lbl">Sold-to party:</span> <span class="meta-val">{{ $buyerName }}</span></div>
                    @if(!empty($buyerAddress))<div style="padding-left: 95px;" class="meta-val">{{ $buyerAddress }}</div>@endif
                    @if(!empty($buyerCity))<div><span class="meta-lbl">City:</span> <span class="meta-val">{{ $buyerCity }}</span></div>@endif
                    @if(!empty($buyerPhone))<div><span class="meta-lbl">Telephone No:</span> <span class="meta-val">{{ $buyerPhone }}</span></div>@endif
                    @if(!empty($buyerCell))<div><span class="meta-lbl">Cell No:</span> <span class="meta-val">{{ $buyerCell }}</span></div>@endif
                    @if(!empty($buyerNtn))<div><span class="meta-lbl">Buyer NTN:</span> <span class="meta-val">{{ $buyerNtn }}</span></div>@endif
                    @if(!empty($buyerStrn))<div><span class="meta-lbl">Buyer STRN:</span> <span class="meta-val">{{ $buyerStrn }}</span></div>@endif
                </td>

                <!-- Column 2: Ship-to Info -->
                <td class="meta-col-2">
                    <div><span class="meta-lbl">Ship-to party:</span> <span class="meta-val">{{ $buyerName }}</span></div>
                    @if(!empty($plantWarehouse))<div style="padding-left: 95px;" class="meta-val">{{ $plantWarehouse }}</div>@endif
                    @if(!empty($buyerAddress))<div style="padding-left: 95px;" class="meta-val">{{ $buyerAddress }}</div>@endif
                    @if(!empty($buyerCity))<div><span class="meta-lbl">City:</span> <span class="meta-val">{{ $buyerCity }}</span></div>@endif
                    @if(!empty($buyerPhone))<div><span class="meta-lbl">Telephone (Ship):</span> <span class="meta-val">{{ $buyerPhone }}</span></div>@endif
                    @if(!empty($buyerCell))<div><span class="meta-lbl">Cell No (Ship):</span> <span class="meta-val">{{ $buyerCell }}</span></div>@endif
                </td>

                <!-- Column 3: Invoice & Document Details -->
                <td class="meta-col-3">
                    <div><span class="meta-lbl">Invoice No/ Invoice date:</span> <span class="meta-val">{{ $invNumber }}/ {{ $purchaseDateFormatted }}</span></div>
                    @if(!empty($poNumber))
                        <div><span class="meta-lbl">Purchase Order:</span> <span class="meta-val">{{ $poNumber }}</span></div>
                    @endif
                    @if(!empty($plantWarehouse))
                        <div><span class="meta-lbl">Plant / Warehouse:</span> <span class="meta-val">{{ $plantWarehouse }}</span></div>
                    @endif
                    @if(!empty($vendorStrn) && $vendorStrn !== '—')
                        <div><span class="meta-lbl">Sales Tax Reg. #</span> <span class="meta-val">{{ $vendorStrn }}</span></div>
                    @endif
                    @if(!empty($vendorNtn) && $vendorNtn !== '—')
                        <div><span class="meta-lbl">NTN No:</span> <span class="meta-val">{{ $vendorNtn }}</span></div>
                    @endif
                    @if(!empty($vendorCnic) && $vendorCnic !== '—')
                        <div><span class="meta-lbl">CNIC:</span> <span class="meta-val">{{ $vendorCnic }}</span></div>
                    @endif
                    @if(!empty($purchase->note))
                        <div><span class="meta-lbl">Reference / Note:</span> <span class="meta-val">{{ $purchase->note }}</span></div>
                    @endif
                </td>
            </tr>
        </table>

        <!-- 4. Items Table Section -->
        <div class="table-items-wrapper">
            <div class="schedule-header">Third Schedule Items:</div>

            <table class="fbr-items-table">
                <thead>
                    <tr>
                        <th style="width: 16%; text-align: left;">Item Description</th>
                        <th style="width: 6%; text-align: center;">HS Code</th>
                        <th style="width: 4.5%; text-align: center;">Qty.</th>
                        <th style="width: 4.5%; text-align: center;">Del. Cart</th>
                        <th style="width: 6.5%; text-align: center;">Net Wt.</th>
                        <th style="width: 7.5%; text-align: center;">Retail Value Exc. All Taxes</th>
                        <th style="width: 8%; text-align: center;">Trade Value Exc. All Taxes</th>
                        <th style="width: 5%; text-align: center;">Disc Rate (%)</th>
                        <th style="width: 7%; text-align: center;">Discount Value</th>
                        <th style="width: 8%; text-align: center;">Value After Discount</th>
                        <th style="width: 5%; text-align: center;">Sales Tax Rate (%)</th>
                        <th style="width: 7.5%; text-align: center;">Sales Tax on Retail Value</th>
                        <th style="width: 7.5%; text-align: center;">Sales Tax on Disct. Trade</th>
                        <th style="width: 7.5%; text-align: center;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->items as $item)
                        @php
                            $ppb = (float)($item->pieces_per_box > 0 ? $item->pieces_per_box : ($item->product->pieces_per_box ?? 1));
                            if ($ppb <= 0) $ppb = 1;

                            $rawUnit = strtolower(trim($item->unit ?? ''));
                            $isPiece = in_array($rawUnit, ['pcs', 'pc', 'piece']);
                            $isCtn = in_array($rawUnit, ['carton', 'ctn', 'box', 'bandal', 'bundal', 'bndl']) || (!$isPiece && in_array($item->size_mode, ['by_cartons', 'by_bandal']));

                            if ($isCtn) {
                                if ($item->boxes_qty > 0 || $item->loose_qty > 0) {
                                    $boxes = (int) $item->boxes_qty;
                                    $loosePieces = (int) $item->loose_qty;
                                } else {
                                    [$boxes, $loosePieces] = \App\Http\Controllers\PurchaseController::parseCartonQty($item->qty);
                                }
                                $totalPieces = ($boxes * $ppb) + $loosePieces;
                                $numCartons = $ppb > 0 ? ($totalPieces / $ppb) : $boxes;
                            } elseif ($isPiece) {
                                $totalPieces = (float) $item->qty;
                                $numCartons = $ppb > 1 ? ($totalPieces / $ppb) : 0;
                            } else {
                                $totalPieces = (float) $item->qty;
                                $numCartons = $ppb > 1 ? ($totalPieces / $ppb) : 0;
                            }

                            $baseProductName = $item->product->item_name ?? 'Item';
                            $expDate = !empty($item->exp_date) ? \Carbon\Carbon::parse($item->exp_date)->format('d.m.Y') : null;
                            $batchNo = $item->batch_no ?? null;

                            // Extract variant label from item color/variant field (supports base64 JSON, plain JSON, or string; no item_code)
                            $variantText = '';
                            $rawColor = $item->color ?? null;
                            if (!empty($rawColor)) {
                                $decoded = null;
                                if (is_string($rawColor)) {
                                    $b64 = base64_decode($rawColor, true);
                                    if ($b64 !== false) {
                                        $decoded = json_decode($b64, true);
                                    }
                                    if (!is_array($decoded)) {
                                        $decoded = json_decode($rawColor, true);
                                    }
                                } elseif (is_array($rawColor)) {
                                    $decoded = $rawColor;
                                }

                                if (is_array($decoded)) {
                                    $vName = trim((string)($decoded['name'] ?? ($decoded['variant_name'] ?? '')));
                                    $vSize = trim((string)($decoded['size'] ?? ''));
                                    $vColor = trim((string)($decoded['color'] ?? ''));

                                    if ($vName !== '' && strcasecmp($vName, $baseProductName) !== 0) {
                                        $variantText = $vName;
                                    } else {
                                        $parts = array_filter([
                                            ($vSize !== '' && $vSize !== '-') ? $vSize : null,
                                            ($vColor !== '' && $vColor !== '-') ? $vColor : null,
                                        ]);
                                        $variantText = implode(' / ', $parts);
                                    }
                                } elseif (is_string($rawColor) && trim($rawColor) !== '' && trim($rawColor) !== '[]' && trim($rawColor) !== '-') {
                                    $variantText = trim($rawColor);
                                }
                            }

                            $fullDesc = $variantText !== '' ? strtoupper($variantText) : strtoupper($baseProductName);

                            $rVal = (float)($item->retail_value ?: (($item->retail_price ?: ($item->product->retail_price ?? 0)) * $totalPieces));
                            $tVal = (float)($item->trade_value ?: ($item->price * (float)$item->qty));
                            $discAmt = (float)($item->item_discount ?? 0);
                            $discPct = $tVal > 0 ? ($discAmt / $tVal) * 100 : 0;
                            $vAftDisc = (float)($item->value_after_discount ?: max(0, $tVal - $discAmt));
                            $stRet = (float)($item->sales_tax_on_retail ?? 0);
                            $stTrd = (float)($item->sales_tax_on_trade ?? 0);
                            $lineTotal = (float)$item->line_total;
                            $gstPct = (float)($item->gst_percent ?: ($item->product->taxType->rate ?? 18));
                            $rowNetWeightKg = $resolveItemNetWeightKg($item, (float)$totalPieces);
                        @endphp
                        <tr>
                            <td class="text-start">
                                <div>{{ $fullDesc }}</div>
                            </td>
                            <td class="text-center font-monospace">{{ $item->product->hs_code ?? '2007.9900' }}</td>
                            <td class="text-end font-monospace">{{ (int)$totalPieces }}</td>
                            <td class="text-end font-monospace">{{ number_format($numCartons, 2) }}</td>
                            <td class="text-end font-monospace">{{ $rowNetWeightKg > 0 ? $formatKgToKgGm($rowNetWeightKg) : '—' }}</td>
                            <td class="text-end font-monospace">{{ number_format($rVal, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($tVal, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($discPct, 2) }} %</td>
                            <td class="text-end font-monospace">{{ number_format($discAmt, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($vAftDisc, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($gstPct, 2) }}%</td>
                            <td class="text-end font-monospace">{{ number_format($stRet, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($stTrd, 2) }}</td>
                            <td class="text-end font-monospace"><strong>{{ number_format($lineTotal, 2) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td class="text-start fw-bold">Sub Total :</td>
                        <td></td>
                        <td class="text-end font-monospace fw-bold">{{ (int)$totQty }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totCartons, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ $totNetWeight > 0 ? $formatKgToKgGm($totNetWeight) : '0 GM' }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totRetailVal, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totTradeVal, 2) }}</td>
                        <td></td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totDiscVal, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totValAfterDisc, 2) }}</td>
                        <td></td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totStRetail, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totStTrade, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totLineTotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-start fw-bold">Grand Total :</td>
                        <td></td>
                        <td class="text-end font-monospace fw-bold">{{ (int)$totQty }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totCartons, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ $totNetWeight > 0 ? $formatKgToKgGm($totNetWeight) : '0 GM' }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totRetailVal, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totTradeVal, 2) }}</td>
                        <td></td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totDiscVal, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totValAfterDisc, 2) }}</td>
                        <td></td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totStRetail, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totStTrade, 2) }}</td>
                        <td class="text-end font-monospace fw-bold">{{ number_format($totLineTotal, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- 5. Summary Lines Section -->
        <table class="summary-lines-table">
            @if((float)($purchase->freight_less ?? 0) > 0)
            <tr>
                <td class="sum-lbl-col">Less Freight:</td>
                <td class="sum-val-col font-monospace">{{ number_format((float)$purchase->freight_less, 2) }}</td>
            </tr>
            @endif
            @if((float)($purchase->income_tax_153a ?? 0) > 0)
            <tr>
                <td class="sum-lbl-col">Withholding Income Tax (U/S 153A):</td>
                <td class="sum-val-col font-monospace">{{ number_format((float)$purchase->income_tax_153a, 2) }}</td>
            </tr>
            @endif
            @if((float)($purchase->unregistered_sales_tax ?? 0) > 0)
            <tr>
                <td class="sum-lbl-col">Sales Tax on Un-Registered:</td>
                <td class="sum-val-col font-monospace">{{ number_format((float)$purchase->unregistered_sales_tax, 2) }}</td>
            </tr>
            @endif
            @if((float)($purchase->wht_amount ?? 0) > 0)
            @php
                $whtAlreadyInRowTotals = abs(($totValAfterDisc + $totStRetail + $totStTrade + (float)$purchase->wht_amount) - $totLineTotal) < 1.0;
            @endphp
            <tr>
                <td class="sum-lbl-col">WHT @ {{ number_format((float)($purchase->wht_percent ?? 0), 2) }}% u/s 236G{{ $whtAlreadyInRowTotals ? ' (Incl. in Total)' : '' }}:</td>
                <td class="sum-val-col font-monospace">{{ number_format((float)$purchase->wht_amount, 2) }}</td>
            </tr>
            @endif
            <tr class="final-words-row">
                <td class="sum-lbl-col">
                    {{ $wordsAmount }}
                </td>
                <td class="sum-val-col font-monospace">
                    {{ number_format($purchase->net_amount, 2) }}
                </td>
            </tr>
        </table>

        <!-- 6. Footer Weight & Certificate Section -->
        <div class="footer-details-grid">
            <!-- Left: Weights -->
            <div class="footer-weight-col">
                <table>
                    <tr>
                        <td style="width: 80px;">Total Units</td>
                        <td class="font-monospace">{{ number_format($totQty, 3) }}</td>
                    </tr>
                    <tr>
                        <td>Total Cartons</td>
                        <td class="font-monospace">{{ number_format($totCartons, 3) }}</td>
                    </tr>
                    <tr>
                        <td>Net Weight</td>
                        <td class="font-monospace">{{ $totNetWeight > 0 ? $formatKgToKgGm($totNetWeight) : '0 GM' }}</td>
                    </tr>
                    <tr>
                        <td>Gross Weight</td>
                        <td class="font-monospace">{{ $totGrossWeight > 0 ? $formatKgToKgGm($totGrossWeight) : '0 GM' }}</td>
                    </tr>
                </table>
            </div>

            <!-- Center & Right: Compliance Statements -->
            <div class="footer-notes-col">
                <div>" This is a system generated Sales Tax Invoice and it does not require any signature "</div>
                <div>" This is to certify that goods supplied against sales tax invoice shall be exempted from WHT as per the exemption certificate "</div>
            </div>
        </div>

    </div>

</body>

</html>
