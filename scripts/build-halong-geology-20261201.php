<?php
/**
 * Ha Long Bay geology (2026-12-01): builds the CMS fields of the NEW article (7 languages) from the approved Markdown in
 * database/data/halong-geology-20261201 and writes halong-geology-20261201.json + <lang>.html for review. Local only.
 *
 *   python3 scripts/geology-diagrams-20261201.py      (the four diagrams, 7 languages, SVG)
 *   php scripts/build-halong-geology-20261201.php
 *
 * Kept from the Markdown: wording, the 14 numbered sections, FAQ and sources. Added / changed (see the SEO audit):
 *   - an "At a glance" list at the end of the introduction (facts restated from the article itself, no new figures);
 *   - four original diagrams (timeline, fengcong/fenglin, sea-level change, cave formation) and eight licensed photos
 *     as <figure> with localized caption, alt text and attribution, at fixed sections (17 H2 in every language, checked);
 *   - every internal link mapped to the verified page in the article's own language (the drafts linked EN readers
 *     to Vietnamese cave pages);
 *   - external links open in a new tab; a closing photo-credits line credits the cover with links.
 */

use League\CommonMark\GithubFlavoredMarkdownConverter;

$root = __DIR__ . '/..';
require $root . '/vendor/autoload.php';
$dir = $root . '/database/data/halong-geology-20261201';
const UP = '/upload/2026/12/01/';
const CC_BY2 = ['CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/'];
const CC_BY4 = ['CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/'];
const CC0 = ['CC0', 'https://creativecommons.org/publicdomain/zero/1.0/'];

$photos = [
    'hero' => ['file' => 'halong-bay-limestone-towers.jpg', 'w' => 1920, 'h' => 1299, 'author' => 'Warren Wong (Unsplash)', 'license' => CC0, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:H%E1%BA%A1_Long_Bay,_Vietnam_(Unsplash_-HtfdIHSbsE).jpg'],
    'fengcong' => ['file' => 'halong-bay-clustered-limestone-peaks.jpg', 'w' => 1600, 'h' => 1067, 'author' => 'Richard Mortel', 'license' => CC_BY2, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:Ha_Long_Bay,_northern_Vietnam_(54)_(24669090708).jpg'],
    'fenglin' => ['file' => 'halong-bay-isolated-limestone-towers.jpg', 'w' => 1600, 'h' => 1067, 'author' => '© Vyacheslav Argenberg', 'license' => CC_BY4, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:Vietnam,_Ha_Long_Bay,_Rocks.jpg'],
    'sungsot' => ['file' => 'sung-sot-cave-chamber-2024.jpg', 'w' => 1600, 'h' => 1068, 'author' => 'Jakub Hałun', 'license' => CC_BY4, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:Sung_Sot_Cave,_Ha_Long_Bay,_Vietnam,_20240128_1549_3836.jpg'],
    'thiencung' => ['file' => 'thien-cung-cave-stalactites.jpg', 'w' => 1600, 'h' => 1068, 'author' => 'xiquinhosilva', 'license' => CC_BY2, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:Thien_Cung_Cave_(32046597204).jpg'],
    'notch' => ['file' => 'halong-bay-marine-notch.jpg', 'w' => 1600, 'h' => 1067, 'author' => 'Richard Mortel', 'license' => CC_BY2, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:Ha_Long_Bay,_northern_Vietnam_(53)_(26765527709).jpg'],
    'luon' => ['file' => 'luon-cave-passage-2024.jpg', 'w' => 1600, 'h' => 1068, 'author' => 'Jakub Hałun', 'license' => CC_BY4, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:Hang_Lu%E1%BB%93n_Cave,_Ha_Long_Bay,_Vietnam,_20240128_1452_3806.jpg'],
    'satellite' => ['file' => 'ha-long-bai-tu-long-landsat-2020.jpg', 'w' => 1600, 'h' => 1067, 'author' => 'NASA Earth Observatory (Joshua Stevens)', 'license' => null, 'resized' => true,
        'page' => 'https://commons.wikimedia.org/wiki/File:Bai_Tu_Long_Bay.jpeg'],
];
$diagrams = ['timeline', 'fengcong-fenglin', 'sea-level', 'cave']; // size read from each language's SVG
// [kind, key, H2 section index, 'first' (after the section's first paragraph) | 'last' (end of section)]
$placement = [
    ['facts', null, 0, 'last'],
    ['diagram', 'timeline', 1, 'first'],
    ['photo', 'fengcong', 2, 'last'],
    ['diagram', 'fengcong-fenglin', 3, 'first'], ['photo', 'fenglin', 3, 'last'],
    ['diagram', 'sea-level', 4, 'first'],
    ['diagram', 'cave', 5, 'first'], ['photo', 'sungsot', 5, 'last'],
    ['photo', 'thiencung', 6, 'last'],
    ['photo', 'notch', 7, 'last'],
    ['photo', 'luon', 8, 'last'],
    ['photo', 'satellite', 10, 'last'],
];
// Draft URLs (identical in all seven files) => page in the article's language.
$routes = [
    'en' => ['sungsot' => '/destinations/sung-sot-cave', 'thiencung' => '/destinations/thien-cung-cave', 'luon' => '/destinations/luon-cave', 'tienong' => '/destinations/tien-ong-cave',
        'gr1' => '/cruise/green-ruby-1-3.html', 'itin' => '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html'],
    'vi' => ['sungsot' => '/vi/dia-diem-tham-quan/hang-sung-sot', 'thiencung' => '/vi/dia-diem-tham-quan/dong-thien-cung', 'luon' => '/vi/dia-diem-tham-quan/hang-luon',
        'tienong' => '/vi/dia-diem-tham-quan/hang-tien-ong', 'gr1' => '/vi/du-thuyen/green-ruby-1-1.html', 'itin' => '/vi/hanh-trinh/3-ngay-2-dem-dau-an-ha-long-1-8.html'],
];
foreach (['de' => [13, 27], 'fr' => [9, 19], 'es' => [11, 23], 'ja' => [7, 15], 'ko' => [15, 31]] as $code => [$c, $i]) {
    $routes[$code] = ['sungsot' => "/$code/destinations/sung-sot-cave", 'thiencung' => "/$code/destinations/thien-cung-cave", 'luon' => "/$code/destinations/luon-cave",
        'tienong' => "/$code/destinations/tien-ong-cave", 'gr1' => "/$code/cruise/green-ruby-1-$c.html", 'itin' => "/$code/itinerary/the-halong-immersion-3-days-2-nights-$c-$i.html"];
}
$draftUrls = [
    'https://greenrubycruises.com/vi/dia-diem-tham-quan/hang-sung-sot' => 'sungsot', 'https://greenrubycruises.com/vi/dia-diem-tham-quan/dong-thien-cung' => 'thiencung',
    'https://greenrubycruises.com/destinations/luon-cave' => 'luon', 'https://greenrubycruises.com/vi/dia-diem-tham-quan/hang-tien-ong' => 'tienong',
    'https://greenrubycruises.com/cruise/green-ruby-1-3.html' => 'gr1', 'https://greenrubycruises.com/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => 'itin',
];

$lang = require __DIR__ . '/halong-geology-20261201-strings.php';

function fail(string $message): never
{
    fwrite(STDERR, "ERROR: $message\n");
    exit(1);
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function attribution(array $p, array $l): string
{
    $author = '<a href="' . e($p['page']) . '" target="_blank" rel="noreferrer noopener">' . e($p['author']) . '</a>';
    $licence = $p['license'] ? '<a href="' . e($p['license'][1]) . '" target="_blank" rel="noreferrer noopener">' . e($p['license'][0]) . '</a>' : e($l['pd']);

    return e($l['photo']) . $l['sep'] . $author . ', ' . $licence . ', ' . e($l['via']) . ($p['resized'] ? ' (' . e($l['resized']) . ')' : '');
}

function parse(string $text): array
{
    preg_match('/^---\n(.*?)\n---\n(.*)$/s', $text, $m) || fail('no front matter');
    $meta = [];
    foreach (explode("\n", $m[1]) as $line) {
        if (preg_match('/^(\w+):\s*(.*)$/', $line, $kv)) {
            $meta[$kv[1]] = preg_replace('/^"(.*)"$/', '$1', trim($kv[2]));
        }
    }

    return [$meta, $m[2]];
}

$converter = new GithubFlavoredMarkdownConverter(['html_input' => 'strip', 'allow_unsafe_links' => false]);
$out = [];
foreach ($lang as $code => $l) {
    [$meta, $body] = parse((string) file_get_contents("$dir/halong-bay-geology-$code.md"));
    ($meta['lang'] ?? null) === $code || fail("$code: front matter lang");
    preg_match('/^\s*# (.+?)\n+\*(.+?)\*\n+(.*)$/s', $body, $m) || fail("$code: expected '# title' then an italic deck");
    [, $title, $lead, $md] = $m;

    $mapped = 0;
    $md = preg_replace_callback('/\]\((https:\/\/greenrubycruises\.com[^)\s]*)\)/u', function ($x) use ($code, $routes, $draftUrls, &$mapped) {
        isset($draftUrls[$x[1]]) || fail("$code: no mapping for {$x[1]}");
        $mapped++;

        return '](' . $routes[$code][$draftUrls[$x[1]]] . ')';
    }, $md);
    $mapped === 9 || fail("$code: expected 9 internal links, mapped $mapped");

    $html = trim($converter->convert($md)->getContent());
    // H2 "1. Title" -> "Title": the template numbers its table of contents itself.
    $html = preg_replace('/<h2>\d+\.\s+/u', '<h2>', $html);
    $html = preg_replace('/<a href="(https?:\/\/(?!greenrubycruises\.com)[^"]+)">/u', '<a href="$1" target="_blank" rel="noreferrer noopener">', $html);

    $parts = preg_split('/(?=<h2>)/', $html);
    $sections = array_slice($parts, 1);
    count($sections) === 17 || fail("$code: expected 17 H2 sections, found " . count($sections));
    foreach ($placement as [$kind, $key, $index, $where]) {
        if ($kind === 'facts') {
            $block = "\n<h3>" . e($l['facts_title']) . "</h3>\n<ul>" . implode('', array_map(fn ($f) => '<li><strong>' . e($f[0]) . '</strong>' . $l['colon'] . e($f[1]) . '</li>', $l['facts'])) . "</ul>\n";
        } elseif ($kind === 'diagram') {
            $svgFile = "$dir/upload/2026/12/01/halong-geology-$key-$code.svg";
            preg_match('/viewBox="0 0 (\d+) (\d+)"/', (string) @file_get_contents($svgFile), $vb) || fail("$code: missing or unsized $svgFile");
            [, $w, $h] = $vb;
            $block = "\n<figure><img src=\"" . UP . "halong-geology-$key-$code.svg\" alt=\"" . e($l['d_alt'][$key]) . "\" width=\"$w\" height=\"$h\" style=\"width: {$w}px\" />"
                . '<figcaption>' . e($l['d_cap'][$key]) . ' ' . e($l['d_credit']) . "</figcaption></figure>\n";
        } else {
            $p = $photos[$key];
            $block = "\n<figure><img src=\"" . UP . "{$p['file']}\" alt=\"" . e($l['alt'][$key]) . "\" width=\"{$p['w']}\" height=\"{$p['h']}\" />"
                . '<figcaption>' . e($l['cap'][$key]) . ' ' . attribution($p, $l) . "</figcaption></figure>\n";
        }
        if ($where === 'first') {
            $count = 0;
            $sections[$index] = preg_replace('/<\/p>/', "</p>$block", $sections[$index], 1, $count);
            $count === 1 || fail("$code: no paragraph in section $index");
        } else {
            // before a trailing <hr> (the CTA separator) if the section ends with one
            $sections[$index] = preg_match('/<hr\s*\/?>\s*$/', $sections[$index])
                ? preg_replace('/(<hr\s*\/?>\s*)$/', $block . '$1', $sections[$index])
                : rtrim($sections[$index]) . $block;
        }
    }
    $sections[16] = rtrim($sections[16]) . "\n<p><small>" . e($l['credits']) . ' — ' . e($l['cap']['hero']) . ' ' . attribution($photos['hero'], $l) . "</small></p>\n";
    $html = $parts[0] . implode('', $sections);

    mb_strlen($meta['seo_title']) <= 65 || fail("$code: seo_title over 65");
    mb_strlen($meta['meta_description']) <= 160 || fail("$code: meta_description over 160");
    $out[$code] = [
        'slug' => $l['slug'], 'category' => $l['category'], 'title' => trim($title), 'lead' => trim($lead),
        'seo_title' => $meta['seo_title'], 'seo_description' => $meta['meta_description'], 'focus_keyword' => $meta['primary_keyword'],
        'image_link' => UP . $photos['hero']['file'], 'image_alt' => $l['alt']['hero'], 'image_credit' => $l['credit'], 'content' => $html,
    ];
    file_put_contents("$dir/$code.html", "<!-- generated by scripts/build-halong-geology-20261201.php: review copy -->\n<h1>" . e(trim($title)) . "</h1>\n<p><em>" . e(trim($lead)) . "</em></p>\n$html\n");
    printf("%-3s %-34s seo_title %2d  desc %3d  figures %2d  internal links %d\n", $code, $l['slug'], mb_strlen($meta['seo_title']), mb_strlen($meta['meta_description']),
        substr_count($html, '<figure>'), preg_match_all('/href="\//', $html));
}
file_put_contents("$dir/halong-geology-20261201.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
echo "Wrote halong-geology-20261201.json\n";
