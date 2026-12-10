<?php
declare(strict_types=1);

/** Minimal QR Code encoder for version 5-L, byte mode, mask 0. */
function qr_gf_multiply(int $x, int $y): int {
    $z = 0;
    for ($i = 7; $i >= 0; $i--) {
        $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
        $z ^= (($y >> $i) & 1) * $x;
    }
    return $z;
}

function qr_remainder(array $data, int $degree = 26): array {
    $generator = [1];
    $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        $next = array_fill(0, count($generator) + 1, 0);
        foreach ($generator as $j => $coefficient) {
            $next[$j] ^= $coefficient;
            $next[$j + 1] ^= qr_gf_multiply($coefficient, $root);
        }
        $generator = $next;
        $root = qr_gf_multiply($root, 2);
    }
    $work = array_merge($data, array_fill(0, $degree, 0));
    for ($i = 0; $i < count($data); $i++) {
        $factor = $work[$i];
        if ($factor === 0) continue;
        foreach ($generator as $j => $coefficient) $work[$i + $j] ^= qr_gf_multiply($coefficient, $factor);
    }
    return array_slice($work, count($data));
}

function qr_format_bits(int $mask = 0): int {
    $value = (1 << 3) | $mask; // Error correction level L.
    $remainder = $value << 10;
    for ($i = 14; $i >= 10; $i--) if (($remainder >> $i) & 1) $remainder ^= 0x537 << ($i - 10);
    return (($value << 10) | $remainder) ^ 0x5412;
}

function qr_matrix(string $text): array {
    $bytes = array_values(unpack('C*', $text) ?: []);
    if (count($bytes) > 106) throw new LengthException('Alamat verifikasi terlalu panjang untuk QR surat.');
    $bits = [];
    $append = static function (int $value, int $length) use (&$bits): void {
        for ($i = $length - 1; $i >= 0; $i--) $bits[] = ($value >> $i) & 1;
    };
    $append(0x4, 4); // Byte mode.
    $append(count($bytes), 8); // Versions 1-9 use an 8-bit byte count.
    foreach ($bytes as $byte) $append($byte, 8);
    $capacity = 108 * 8;
    for ($i = 0, $limit = min(4, $capacity - count($bits)); $i < $limit; $i++) $bits[] = 0;
    while (count($bits) % 8 !== 0) $bits[] = 0;
    $data = [];
    foreach (array_chunk($bits, 8) as $chunk) {
        $value = 0;
        foreach ($chunk as $bit) $value = ($value << 1) | $bit;
        $data[] = $value;
    }
    for ($pad = 0xEC; count($data) < 108; $pad ^= 0xEC ^ 0x11) $data[] = $pad;
    $codewords = array_merge($data, qr_remainder($data));
    $stream = [];
    foreach ($codewords as $byte) for ($i = 7; $i >= 0; $i--) $stream[] = ($byte >> $i) & 1;

    $size = 37;
    $matrix = array_fill(0, $size, array_fill(0, $size, null));
    $set = static function (int $x, int $y, bool $dark) use (&$matrix, $size): void {
        if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) $matrix[$y][$x] = $dark;
    };
    foreach ([[0,0],[30,0],[0,30]] as [$left,$top]) {
        for ($dy = -1; $dy <= 7; $dy++) for ($dx = -1; $dx <= 7; $dx++) {
            $x = $left + $dx; $y = $top + $dy;
            if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) continue;
            $dark = $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6
                && ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
            $set($x, $y, $dark);
        }
    }
    // Version 5 has one non-overlapping alignment pattern at (30,30).
    for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) {
        $set(30 + $dx, 30 + $dy, max(abs($dx), abs($dy)) !== 1);
    }
    for ($i = 8; $i < $size - 8; $i++) {
        if ($matrix[6][$i] === null) $set($i, 6, $i % 2 === 0);
        if ($matrix[$i][6] === null) $set(6, $i, $i % 2 === 0);
    }
    $format = qr_format_bits();
    for ($i = 0; $i <= 5; $i++) $set(8, $i, (($format >> $i) & 1) !== 0);
    $set(8, 7, (($format >> 6) & 1) !== 0);
    $set(8, 8, (($format >> 7) & 1) !== 0);
    $set(7, 8, (($format >> 8) & 1) !== 0);
    for ($i = 9; $i < 15; $i++) $set(14 - $i, 8, (($format >> $i) & 1) !== 0);
    for ($i = 0; $i < 8; $i++) $set($size - 1 - $i, 8, (($format >> $i) & 1) !== 0);
    for ($i = 8; $i < 15; $i++) $set(8, $size - 15 + $i, (($format >> $i) & 1) !== 0);
    $set(8, $size - 8, true);

    $bitIndex = 0;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) $right--;
        for ($vertical = 0; $vertical < $size; $vertical++) {
            $upward = (($right + 1) & 2) === 0;
            $y = $upward ? $size - 1 - $vertical : $vertical;
            for ($offset = 0; $offset < 2; $offset++) {
                $x = $right - $offset;
                if ($matrix[$y][$x] !== null) continue;
                $bit = $stream[$bitIndex++] ?? 0;
                if (($x + $y) % 2 === 0) $bit ^= 1;
                $set($x, $y, $bit === 1);
            }
        }
    }
    return $matrix;
}

function qr_svg(string $text): string {
    $matrix = qr_matrix($text);
    $size = count($matrix);
    $path = [];
    foreach ($matrix as $y => $row) foreach ($row as $x => $dark) {
        if ($dark) $path[] = 'M'.($x + 4).' '.($y + 4).'h1v1h-1z';
    }
    $extent = $size + 8;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$extent.' '.$extent.'" role="img" aria-label="QR verifikasi surat" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path d="'.implode('', $path).'" fill="#16324f"/></svg>';
}
