<?php
/**
 * Eco guide refresh (2026-12-01): turns the approved Markdown files in database/data/eco-guide-20261201 into the CMS
 * fields of the existing article "The Complete Guide to Eco-Friendly Luxury Cruises in Ha Long Bay" (EN #221 and its
 * translation group) and writes eco-guide-20261201.json + one <lang>.html per language for review.
 *
 *   php scripts/build-eco-guide-20261201.php
 *
 * Runs locally only (needs league/commonmark from vendor, no app boot). The wording of the Markdown is kept; the only
 * changes are technical and listed in the refresh report:
 *   - H1 -> title, the italic deck under it -> lead, the rest -> content (GFM tables);
 *   - absolute greenrubycruises.com links -> verified site-relative paths (the CMS localizes only relative hrefs;
 *     "/de/" etc. 308-redirect, so the localized home is "/de"), generic home links -> the localized itinerary hub
 *     where the anchor names the voyages;
 *   - links to the English-only eco dashboard carry hreflang="en" and the site's "(in English)" marker per language;
 *   - a few place names and the ship names in section 6 are linked to their existing localized pages (text unchanged);
 *   - "1. " numbers dropped from H2 (the article template numbers its table of contents itself);
 *   - external links open in a new tab with rel="noreferrer noopener", like the rest of the journal;
 *   - seo_title is a varchar(65) column and the template appends " | Green Ruby Cruises": a longer Markdown seo_title
 *     is cut at its colon (the Markdown's own words).
 * Every internal link must be covered by the maps below, and every extra link must match exactly once: else it fails.
 */

use League\CommonMark\GithubFlavoredMarkdownConverter;

$root = __DIR__ . '/..';
require $root . '/vendor/autoload.php';

$dir = $root . '/database/data/eco-guide-20261201';
const SITE = 'https://greenrubycruises.com';

// Languages whose article exists on production (VI has no translation of this article: not built, see the report).
$langs = [
    'en' => [
        'slug' => 'the-complete-guide-to-eco-friendly-luxury-cruises-in-ha-long-bay-2026',
        'category' => 'eco-sustainability',
        'links' => [], // every EN link already points at a live English page: only made relative
        'enMarker' => null,
        'extra' => [
            'Sung Sot Cave' => '/destinations/sung-sot-cave',
            'Dark & Bright Cave' => '/destinations/dark-bright-cave',
        ],
        'image_alt' => 'Design rendering of a Green Ruby ship seen from above, with rooftop solar panels across the upper deck',
    ],
    'de' => [
        'slug' => 'nachhaltige-kreuzfahrt-halong-bucht-worauf-achten',
        'category' => 'nachhaltigkeit',
        'links' => [
            'Green-Ruby-Reiserouten' => '/de/itinerary',
            'Green Ruby Cruises' => '/de',
            'Umweltdaten-Seite' => '/eco-dashboard',
            'die Schiffe und Reisen' => '/de/itinerary',
        ],
        'enMarker' => ' (auf Englisch)',
        'extra' => [
            'Sung-Sot-Höhle' => '/de/destinations/sung-sot-cave',
            'Dorf Viet Hai' => '/de/destinations/viet-hai-village',
        ],
        'ships' => ['Green Ruby 1 ist für Halong, Green Ruby 2 für Lan Ha geplant.', '/de/cruise/green-ruby-1-13.html', '/de/cruise/green-ruby-2-14.html'],
        'image_alt' => 'Entwurfsdarstellung eines Green-Ruby-Schiffs von oben mit Solarmodulen auf dem Oberdeck',
    ],
    'es' => [
        'slug' => 'crucero-sostenible-bahia-de-halong-que-comprobar',
        'category' => 'sostenibilidad',
        'links' => [
            'Green Ruby Cruises y sus itinerarios' => '/es/itinerary',
            'Green Ruby Cruises' => '/es',
            'panel de información ambiental' => '/eco-dashboard',
            'la flota y los itinerarios' => '/es/itinerary',
        ],
        'enMarker' => ' (en inglés)',
        'extra' => [
            'cueva Sung Sot' => '/es/destinations/sung-sot-cave',
            'cuevas Dark & Bright' => '/es/destinations/dark-bright-cave',
        ],
        'ships' => ['Green Ruby 1 navegará por Ha Long y Green Ruby 2 por Lan Ha.', '/es/cruise/green-ruby-1-11.html', '/es/cruise/green-ruby-2-12.html'],
        'image_alt' => 'Render de diseño de un barco de Green Ruby visto desde arriba, con paneles solares en la cubierta superior',
    ],
    'fr' => [
        'slug' => 'croisiere-ecoresponsable-baie-d-halong',
        'category' => 'ecotourisme',
        'links' => [
            'les croisières Green Ruby' => '/fr/itinerary',
            'Green Ruby Cruises' => '/fr',
            'tableau de suivi environnemental' => '/eco-dashboard',
            'les itinéraires et les navires' => '/fr/itinerary',
        ],
        'enMarker' => ' (en anglais)',
        'extra' => [
            'grotte Sung Sot' => '/fr/destinations/sung-sot-cave',
            'Dark & Bright Cave' => '/fr/destinations/dark-bright-cave',
        ],
        'ships' => ['Green Ruby 1 est destiné à Ha Long et Green Ruby 2 à Lan Ha.', '/fr/cruise/green-ruby-1-9.html', '/fr/cruise/green-ruby-2-10.html'],
        'image_alt' => 'Rendu de conception d’un navire Green Ruby vu du dessus, avec des panneaux solaires sur le pont supérieur',
    ],
    'ja' => [
        'slug' => 'the-complete-guide-to-eco-friendly-luxury-cruises-in-ha-long-bay-2026',
        'category' => 'eco-sustainability',
        'links' => [
            'Green Rubyの旅程を見る' => '/ja/itinerary',
            'Green Ruby Cruises' => '/ja',
            '環境データダッシュボード' => '/eco-dashboard',
            '船と旅程' => '/ja/itinerary',
        ],
        'enMarker' => '（英語版）',
        'extra' => [
            'スンソット洞窟' => '/ja/destinations/sung-sot-cave',
            'ダーク＆ブライト洞窟' => '/ja/destinations/dark-bright-cave',
        ],
        'ships' => ['Green Ruby 1はハロン湾、Green Ruby 2はランハー湾向けです。', '/ja/cruise/green-ruby-1-7.html', '/ja/cruise/green-ruby-2-8.html'],
        'image_alt' => '上空から見たGreen Ruby船の設計イメージ。最上部のデッキに太陽光パネルが並ぶ',
    ],
    'ko' => [
        'slug' => 'the-complete-guide-to-eco-friendly-luxury-cruises-in-ha-long-bay-2026',
        'category' => 'eco-sustainability',
        'links' => [
            'Green Ruby 여행 안내' => '/ko/itinerary',
            'Green Ruby Cruises' => '/ko',
            '환경 정보 대시보드' => '/eco-dashboard',
            '선박과 일정 살펴보기' => '/ko/itinerary',
        ],
        'enMarker' => ' (영어)',
        'extra' => [
            '승솟 동굴' => '/ko/destinations/sung-sot-cave',
            '다크 앤 브라이트 동굴' => '/ko/destinations/dark-bright-cave',
        ],
        'ships' => ['Green Ruby 1은 하롱베이, Green Ruby 2는 란하베이를 계획하고 있습니다.', '/ko/cruise/green-ruby-1-15.html', '/ko/cruise/green-ruby-2-16.html'],
        'image_alt' => '위에서 내려다본 Green Ruby 선박의 설계 렌더링. 상부 갑판에 태양광 패널이 설치된 모습',
    ],
];

function fail(string $message): never
{
    fwrite(STDERR, "ERROR: $message\n");
    exit(1);
}

/** Front matter (flat `key: "value"` lines) and the body. */
function parse(string $text): array
{
    if (!preg_match('/^---\n(.*?)\n---\n(.*)$/s', $text, $m)) {
        fail('no front matter');
    }
    $meta = [];
    foreach (explode("\n", $m[1]) as $line) {
        if (preg_match('/^(\w+):\s*(.*)$/', $line, $kv)) {
            $meta[$kv[1]] = preg_replace('/^"(.*)"$/', '$1', trim($kv[2]));
        }
    }

    return [$meta, $m[2]];
}

/** $needle must occur exactly once in $haystack; it becomes $replacement. */
function replaceOnce(string $haystack, string $needle, string $replacement, string $what): string
{
    $count = substr_count($haystack, $needle);
    if ($count !== 1) {
        fail("$what: expected \"$needle\" once, found it $count times");
    }

    return str_replace($needle, $replacement, $haystack);
}

$out = [];
foreach ($langs as $code => $cfg) {
    [$meta, $body] = parse((string) file_get_contents("$dir/eco-friendly-luxury-cruises-$code.md"));
    if (($meta['lang'] ?? null) !== $code) {
        fail("$code: front matter lang is " . ($meta['lang'] ?? 'missing'));
    }

    // H1 -> title; the italic paragraph right under it -> lead (the deck); the rest -> content.
    if (!preg_match('/^\s*# (.+?)\n+\*(.+?)\*\n+(.*)$/s', $body, $m)) {
        fail("$code: expected '# title', then an italic deck paragraph");
    }
    [, $title, $lead, $md] = $m;
    $title = trim($title);
    $lead = trim($lead);
    if (preg_match('/^#\s/m', $md)) {
        fail("$code: a second H1 in the body");
    }

    // Internal links: absolute -> relative, generic homes -> the mapped localized page.
    $seen = [];
    $md = preg_replace_callback('/\[([^\]]+)\]\((https:\/\/greenrubycruises\.com[^)\s]*)\)/u', function ($l) use ($code, $cfg, &$seen) {
        [, $anchor, $url] = $l;
        $path = substr($url, strlen(SITE)) ?: '/';
        if ($code !== 'en') {
            if (!array_key_exists($anchor, $cfg['links'])) {
                fail("$code: no mapping for internal link [$anchor]($url)");
            }
            $path = $cfg['links'][$anchor];
            $seen[$anchor] = true;
        }
        if ($path === '/eco-dashboard' && $cfg['enMarker'] !== null) {
            // English-only page: say so, like the other translated articles do (marker inside the link text).
            return '<a href="/eco-dashboard" hreflang="en">' . htmlspecialchars($anchor . $cfg['enMarker'], ENT_QUOTES) . '</a>';
        }

        return "[$anchor]($path)";
    }, $md);
    foreach (array_keys($cfg['links']) as $anchor) {
        if (!isset($seen[$anchor])) {
            fail("$code: mapped link [$anchor] not found in the Markdown");
        }
    }

    // Place names and the ship names in section 6 -> their existing localized pages (wording unchanged).
    foreach ($cfg['extra'] as $text => $path) {
        $md = replaceOnce($md, $text, "[$text]($path)", "$code place link");
    }
    if (isset($cfg['ships'])) {
        [$sentence, $gr1, $gr2] = $cfg['ships'];
        $linked = preg_replace(['/Green Ruby 1/', '/Green Ruby 2/'], ["[Green Ruby 1]($gr1)", "[Green Ruby 2]($gr2)"], $sentence, 1);
        $md = replaceOnce($md, $sentence, $linked, "$code ship sentence");
    }

    // The raw <a> written above for the dashboard must survive html_input=strip: convert with it allowed, but only
    // that tag can come from us (the Markdown files contain no other HTML; checked below).
    $raw = preg_replace('/<a href="\/eco-dashboard" hreflang="en">.*?<\/a>/u', '', $md);
    if (preg_match('/<[a-z\/][^>]*>/i', $raw)) {
        fail("$code: unexpected raw HTML in the Markdown");
    }
    $html = (new GithubFlavoredMarkdownConverter(['html_input' => 'allow', 'allow_unsafe_links' => false]))->convert($md)->getContent();

    // H2 "1. Title" -> "Title" (the template's table of contents numbers the H2s).
    $html = preg_replace('/<h2>\d+\.\s+/u', '<h2>', $html);
    // External links: new tab, no referrer, like the rest of the journal.
    $html = preg_replace('/<a href="(https?:\/\/(?!greenrubycruises\.com)[^"]+)">/u', '<a href="$1" target="_blank" rel="noreferrer noopener">', $html);
    $html = trim($html);

    // SEO title: varchar(65), the template adds " | Green Ruby Cruises".
    $seoTitle = $meta['seo_title'];
    if (mb_strlen($seoTitle) > 65) {
        $cut = preg_split('/\s*:\s*/u', $seoTitle, 2)[0];
        if (mb_strlen($cut) > 65 || $cut === $seoTitle) {
            fail("$code: seo_title longer than 65 without a colon to cut at");
        }
        $seoTitle = $cut;
    }
    $description = $meta['meta_description'];
    if (mb_strlen($description) > 160) {
        fail("$code: meta_description over 160 characters (the web clips it)");
    }

    $out[$code] = [
        'slug' => $cfg['slug'],
        'category' => $cfg['category'],
        'title' => $title,
        'lead' => $lead,
        'seo_title' => $seoTitle,
        'seo_description' => $description,
        'image_alt' => $cfg['image_alt'],
        'content' => $html,
        'source' => "eco-friendly-luxury-cruises-$code.md",
        'source_seo_title' => $meta['seo_title'],
    ];
    file_put_contents("$dir/$code.html", "<!-- generated by scripts/build-eco-guide-20261201.php: review copy of the content field -->\n<h1>" . htmlspecialchars($title) . "</h1>\n<p><em>" . htmlspecialchars($lead) . "</em></p>\n$html\n");
    printf("%-3s title %3d  seo_title %2d%s  description %3d  lead %3d  content %5d bytes\n", $code, mb_strlen($title), mb_strlen($seoTitle),
        $seoTitle !== $meta['seo_title'] ? ' (cut from ' . mb_strlen($meta['seo_title']) . ')' : '', mb_strlen($description), mb_strlen($lead), strlen($html));
}

file_put_contents("$dir/eco-guide-20261201.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
echo "Wrote $dir/eco-guide-20261201.json\n";
