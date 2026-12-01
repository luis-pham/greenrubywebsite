<?php
/**
 * Eco guide refresh (2026-12-01): updates the existing, published article "The Complete Guide to Eco-Friendly Luxury
 * Cruises in Ha Long Bay" (EN #221) and its published translations (ja, fr, es, de, ko) from the approved Markdown
 * (built by scripts/build-eco-guide-20261201.php into database/data/eco-guide-20261201/eco-guide-20261201.json).
 *
 *   php scripts/eco-guide-refresh-20261201.php                     dry run: what would change, per language
 *   php scripts/eco-guide-refresh-20261201.php --apply             write (one transaction, JSON backup first), revalidate
 *   php scripts/eco-guide-refresh-20261201.php --only=en,ja        limit to some languages
 *   CMS_ROOT=/var/www/html php /tmp/eco-guide/eco-guide-refresh-20261201.php --data=/tmp/eco-guide --apply
 *
 * A content refresh, not a migration: rows are found by (language, slug) and must already exist, be published, sit in
 * the expected category and share one translation group with EN; nothing is created, linked or unlinked. Only the
 * text fields below change (+ updated_at, which becomes dateModified / sitemap lastmod). slug, category, publish_date,
 * is_published, publish_state, image_link and the translation group are never touched. A row whose title is neither
 * the reviewed live title nor the new one (edited in the admin since the review) or that has an open revision is
 * refused. Translations (translation_meta source = EN #221) are re-confirmed against the new EN text afterwards, so
 * the admin does not report them as outdated. Idempotent: re-running after --apply reports "unchanged".
 */

use App\Services\Content\Freshness;
use App\Support\FrontendRevalidator;
use Illuminate\Support\Facades\DB;

$root = getenv('CMS_ROOT') ?: __DIR__ . '/..';
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$options = getopt('', ['apply', 'data:', 'only:']);
$apply = isset($options['apply']);
$dataDir = rtrim($options['data'] ?? $root . '/database/data/eco-guide-20261201', '/');
$only = isset($options['only']) ? explode(',', $options['only']) : null;

const MANAGED = ['title', 'lead', 'content', 'seo_title', 'seo_description', 'image_alt'];
const EN_ID = 221;

// Titles reviewed on the live site on 2026-12-01 (before the refresh). NBSP is compared as a space.
const LIVE_TITLES = [
    'en' => 'The Complete Guide to Eco-Friendly Luxury Cruises in Ha Long Bay',
    'ja' => 'ハロン湾で選ぶエコ・ラグジュアリークルーズ完全ガイド',
    'fr' => 'Croisières de luxe écoresponsables en baie d’Halong : le guide complet',
    'es' => 'Crucero sostenible por la bahía de Halong: qué comprobar antes de reservar',
    'de' => 'Nachhaltige Kreuzfahrt in der Halong-Bucht: worauf Sie achten sollten',
    'ko' => '친환경 하롱베이 크루즈, 무엇을 확인해야 할까요?',
];

function fail(string $message): never
{
    fwrite(STDERR, "REFUSED: $message\n");
    exit(1);
}

function same(?string $a, ?string $b): bool
{
    $n = fn ($s) => trim(str_replace(["\u{00A0}", "\u{202F}", "\r\n"], [' ', ' ', "\n"], (string) $s));

    return $n($a) === $n($b);
}

$data = json_decode((string) file_get_contents("$dataDir/eco-guide-20261201.json"), true);
if (!is_array($data)) {
    fail("no data in $dataDir/eco-guide-20261201.json");
}

// EN #221 is the source of the group; every member must be in its group.
$group = DB::table('content_translations')->where('entity_type', 'article')->where('entity_id', EN_ID)->value('group_key');
if (!$group) {
    fail('EN article #' . EN_ID . ' has no translation group');
}

$plan = [];
foreach ($data as $code => $fields) {
    if ($only && !in_array($code, $only, true)) {
        continue;
    }
    $language = DB::table('ad_language')->where('code', $code)->first();
    if (!$language) {
        fail("$code: language not found");
    }
    if (($language->site_status ?? 'public') !== 'public') {
        fail("$code: language is {$language->site_status}, not public");
    }
    $rows = DB::table('app_article')->where('language_id', $language->id)->where('slug', $fields['slug'])->get();
    if ($rows->count() !== 1) {
        fail("$code: expected one article with slug {$fields['slug']}, found {$rows->count()}");
    }
    $row = $rows->first();
    if ($code === 'en' && (int) $row->id !== EN_ID) {
        fail("en: slug resolves to #{$row->id}, expected #" . EN_ID);
    }
    $category = DB::table('app_category')->where('id', $row->category_id)->value('slug');
    if ($category !== $fields['category']) {
        fail("$code #{$row->id}: category slug is '$category', expected '{$fields['category']}' (the URL would change)");
    }
    if ((int) $row->is_published !== 1 || (property_exists($row, 'publish_state') && $row->publish_state !== null && $row->publish_state !== 'published')) {
        fail("$code #{$row->id}: not published; this script only refreshes live articles");
    }
    $member = DB::table('content_translations')->where('entity_type', 'article')->where('entity_id', $row->id)->value('group_key');
    if ($member !== $group) {
        fail("$code #{$row->id}: not in the translation group of EN #" . EN_ID);
    }
    if (!same($row->title, LIVE_TITLES[$code]) && !same($row->title, $fields['title'])) {
        fail("$code #{$row->id}: title is now \"{$row->title}\" (edited since the review) — re-check before applying");
    }
    $open = DB::table('content_revision')->where('entity_type', 'article')->where('entity_id', $row->id)
        ->whereNull('applied_at')->whereNull('discarded_at')->count();
    if ($open) {
        fail("$code #{$row->id}: has $open open revision(s) in the editorial workflow — apply or discard them first");
    }

    $changes = [];
    foreach (MANAGED as $column) {
        if ((string) ($row->{$column} ?? '') !== (string) $fields[$column]) {
            $changes[$column] = $fields[$column];
        }
    }
    if (mb_strlen($fields['seo_title']) > 65) {
        fail("$code: seo_title over 65 characters");
    }
    $plan[$code] = ['row' => $row, 'changes' => $changes, 'category' => $category];
    printf("%-3s #%-4d /%s/%s  %s\n", $code, $row->id, $category, $row->slug,
        $changes ? 'update: ' . implode(', ', array_keys($changes)) : 'unchanged');
}

$updates = array_filter($plan, fn ($p) => $p['changes']);
if (!$apply) {
    echo "\nDry run: nothing written. Re-run with --apply.\n";
    exit(0);
}
if (!$updates) {
    echo "\nNothing to write.\n";
    exit(0);
}

$ids = array_map(fn ($p) => (int) $p['row']->id, $plan);
$dir = storage_path('app/eco-guide-refresh-backups');
is_dir($dir) || mkdir($dir, 0775, true);
$backupFile = $dir . '/before-' . date('Ymd-His') . '.json';
file_put_contents($backupFile, json_encode([
    'articles' => array_map(fn ($p) => (array) $p['row'], $plan),
    'translation_meta' => DB::table('translation_meta')->where('entity_type', 'article')->whereIn('entity_id', array_values($ids))->get()->map(fn ($r) => (array) $r)->all(),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

$now = now();
DB::transaction(function () use ($updates, $now) {
    foreach ($updates as $u) {
        DB::table('app_article')->where('id', $u['row']->id)->update($u['changes'] + ['updated_at' => $now]);
    }
});

// The translations were refreshed from the same approved source as EN: record EN's new text as their source.
foreach ($plan as $code => $p) {
    $meta = DB::table('translation_meta')->where('entity_type', 'article')->where('entity_id', $p['row']->id)->first();
    if ($meta && (int) $meta->source_entity_id === EN_ID) {
        Freshness::confirm('article', (int) $p['row']->id);
        echo "$code #{$p['row']->id}: freshness " . Freshness::status('article', (int) $p['row']->id) . "\n";
    }
}

$sent = FrontendRevalidator::send(array_merge(['content', 'articles'], array_map(fn ($id) => "article:$id", array_values($ids))), true);
echo 'Written ' . count($updates) . " article(s). Backup: $backupFile. Revalidate: " . ($sent ? 'sent' : 'NOT sent (POST the tags content, articles by hand)') . "\n";
