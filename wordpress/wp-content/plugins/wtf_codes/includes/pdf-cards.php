<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/../lib/php-qrcode/qrcode.php';

function wtfc_pdf_literal($text) {
    $encoded = iconv('UTF-8', 'Windows-1250//TRANSLIT', (string) $text);
    return strtr($encoded === false ? '' : $encoded, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
}

function wtfc_pdf_text($x, $y, $text, $size = 10, $font = 'F1', $color = '0.110 0.149 0.235') {
    return sprintf("BT /%s %.2F Tf %s rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n", $font, $size, $color, $x, $y, wtfc_pdf_literal($text));
}

function wtfc_pdf_centered($x, $y, $width, $text, $size, $font = 'F1') {
    $length = mb_strlen($text);
    $factor = $font === 'F3' ? 0.6 : 0.52;
    $size = min($size, ($width - 16) / max(1, $length * $factor));
    return wtfc_pdf_text($x + ($width - $length * $size * $factor) / 2, $y, $text, $size, $font);
}

function wtfc_coupon_product_name($coupon) {
    $names = [];
    foreach ($coupon->get_product_ids() as $id) {
        $product = wc_get_product($id);
        if ($product) $names[] = html_entity_decode(wp_strip_all_tags($product->get_name()), ENT_QUOTES, 'UTF-8');
    }
    return $names ? implode(', ', $names) : 'Produkt cyfrowy';
}

function wtfc_pdf_card($coupon, $x, $top, $width = 252.5, $height = 240) {
    $code = strtoupper($coupon->get_code());
    if (!preg_match('/^[A-Z0-9-]+$/D', $code)) throw new RuntimeException('Kod zawiera znaki nieobsługiwane przez PDF.');
    $url = add_query_arg('kod', $code, wtfc_redemption_url());
    if (strlen($url) > 500) throw new RuntimeException('Adres odbioru jest zbyt długi do tej karteczki.');
    $matrix = (new \WTF\Codes\Library\QRCode($url, ['s' => 'qrm']))->matrix();
    if (!$matrix || !is_array($matrix)) throw new RuntimeException('Nie udało się wygenerować QR.');
    $bottom = $top - $height;
    $stream = sprintf("q 1 1 1 rg %.2F %.2F %.2F %.2F re f 0.78 0.81 0.85 RG 0.5 w %.2F %.2F %.2F %.2F re S\n", $x, $bottom, $width, $height, $x, $bottom, $width, $height);
    $stream .= sprintf("0.565 0.757 0.114 rg %.2F %.2F %.2F 4 re f\n", $x, $top - 4, $width);
    $stream .= wtfc_pdf_text($x + 16, $top - 22, 'WHAT THE FROG', 8, 'F2');
    $stream .= wtfc_pdf_text($x + 16, $top - 40, 'Odbierz swój produkt', 15, 'F2');
    $name = wtfc_coupon_product_name($coupon);
    $name = mb_strlen($name) > 65 ? mb_substr($name, 0, 62) . '…' : $name;
    $name_size = min(9, ($width - 32) / max(1, mb_strlen($name) * 0.55));
    $stream .= wtfc_pdf_text($x + 16, $top - 54, $name, $name_size);
    $qr_size = 100;
    $qr_x = $x + ($width - $qr_size) / 2;
    $qr_top = $top - 62;
    $count = count($matrix);
    $module = $qr_size / ($count + 8);
    $stream .= "0 0 0 rg\n";
    foreach ($matrix as $row => $modules) {
        for ($col = 0; $col < $count; $col++) {
            if (!$modules[$col]) continue;
            $start = $col;
            while ($col + 1 < $count && $modules[$col + 1]) $col++;
            $stream .= sprintf("%.4F %.4F %.4F %.4F re f\n", $qr_x + ($start + 4) * $module, $qr_top - ($row + 5) * $module, ($col - $start + 1) * $module, $module);
        }
    }
    $url_lines = str_split($url, 57);
    if (count($url_lines) > 3) throw new RuntimeException('Adres odbioru jest zbyt długi do tej karteczki.');
    $url_top = $top - 171;
    foreach ($url_lines as $index => $line) $stream .= wtfc_pdf_centered($x + 10, $url_top - $index * 8, $width - 20, $line, 6.7);
    $stream .= wtfc_pdf_centered($x, $top - 203, $width, 'KOD DO WPISANIA', 7, 'F2');
    $stream .= wtfc_pdf_centered($x, $top - 219, $width, $code, 13, 'F3');
    $stream .= wtfc_pdf_centered($x, $top - 232, $width, 'Zeskanuj QR i zaloguj się, aby odebrać produkt.', 7);
    $stream .= "Q\n";
    return [$stream, $url, [$x + 10, $top - 194, $x + $width - 10, $top - 60]];
}

function wtfc_codes_pdf($coupons) {
    if (!$coupons) throw new InvalidArgumentException('Brak kodów do eksportu.');
    $encoding = '<< /Type /Encoding /BaseEncoding /WinAnsiEncoding /Differences [140 /Sacute 143 /Zacute 156 /sacute 159 /zacute 163 /Lslash 165 /Aogonek 175 /Zdotaccent 179 /lslash 185 /aogonek 191 /zdotaccent 198 /Cacute 202 /Eogonek 209 /Nacute 230 /cacute 234 /eogonek 241 /nacute] >>';
    $objects = [
        1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => '',
        3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding 6 0 R >>',
        4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding 6 0 R >>',
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding 6 0 R >>', 6 => $encoding,
    ];
    $kids = [];
    $pages = array_chunk($coupons, 6);
    foreach ($pages as $page_index => $page) {
        $page_id = count($objects) + 1;
        $stream_id = $page_id + 1;
        $objects[$page_id] = '';
        $objects[$stream_id] = '';
        $kids[] = $page_id . ' 0 R';
        $stream = '';
        $annotations = [];
        foreach ($page as $index => $coupon) {
            [$card, $url, $rect] = wtfc_pdf_card($coupon, 36 + ($index % 2) * 270.5, 804 - intdiv($index, 2) * 252);
            $stream .= $card;
            $annotation_id = count($objects) + 1;
            $objects[$annotation_id] = '<< /Type /Annot /Subtype /Link /Rect [' . implode(' ', $rect) . '] /Border [0 0 0] /A << /S /URI /URI (' . wtfc_pdf_literal($url) . ') >> >>';
            $annotations[] = $annotation_id . ' 0 R';
        }
        $stream .= wtfc_pdf_text(36, 25, 'WTF Kody | A4 | 100% | ' . ($page_index + 1) . '/' . count($pages), 7);
        $compressed = gzcompress($stream);
        $objects[$stream_id] = '<< /Length ' . strlen($compressed) . " /Filter /FlateDecode >>\nstream\n" . $compressed . "\nendstream";
        $objects[$page_id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents ' . $stream_id . ' 0 R /Annots [' . implode(' ', $annotations) . '] >>';
    }
    $objects[2] = '<< /Type /Pages /Count ' . count($pages) . ' /Kids [' . implode(' ', $kids) . '] >>';
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0];
    foreach ($objects as $id => $object) {
        $offsets[$id] = strlen($pdf);
        $pdf .= $id . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($objects as $id => $object) $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
    return $pdf . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
}
