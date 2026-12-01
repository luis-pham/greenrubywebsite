<?php
/**
 * Ha Long Bay floating villages (2026-12-01): creates ONE new article in seven languages (one translation group), the
 * SEO registry rows (EN/VI) and three inbound links, from database/data/floating-villages-20261201/floating-villages-20261201.json
 * (built by scripts/build-floating-villages-20261201.php).
 *
 *   php scripts/floating-villages-20261201.php                      dry run: what would be created / changed
 *   php scripts/floating-villages-20261201.php --apply              create everything as DRAFTS (nothing public)
 *   php scripts/floating-villages-20261201.php --apply --publish    create (or finish) and publish all seven
 *   CMS_ROOT=/var/www/html php /tmp/fv/floating-villages-20261201.php --data=/tmp/fv --apply --publish
 *
 * - EN and VI rows are inserted (legacy languages) and linked; ja/fr/es/de/ko are created from EN with
 *   TranslationFactory (category mapped, group attached, translation_meta), filled with their approved text, given
 *   their slug through SlugService (validated, logged), confirmed fresh, and walked through the editorial workflow.
 * - Idempotent: a language whose (language, slug) row exists in the group is only brought up to date; a slug used
 *   by any OTHER row is refused (no duplicates). Category and slug are checked before anything is written.
 * - The cover and inline photos must be in public/upload before running (checked).
 * - Inbound links are guarded text edits (the reviewed passage must occur exactly once, else that edit is skipped
 *   and reported); a JSON backup of every row it changes is written first.
 */

use App\Services\Content\ContentTranslations;
use App\Services\Content\Freshness;
use App\Services\Content\SlugService;
use App\Services\Content\SlugValidator;
use App\Services\Content\TranslationFactory;
use App\Services\Content\Workflow;
use App\Services\Seo\KeywordMatcher;
use App\Support\FrontendRevalidator;
use Illuminate\Support\Facades\DB;
use Modules\BackEnd\Entities\AdLanguage;

$root = getenv('CMS_ROOT') ?: __DIR__ . '/..';
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$options = getopt('', ['apply', 'publish', 'data:']);
$apply = isset($options['apply']);
$publish = isset($options['publish']);
$dataDir = rtrim($options['data'] ?? $root . '/database/data/floating-villages-20261201', '/');
const ACTOR = 1;
const REASON = 'New article: Ha Long Bay floating villages (2026-12-01)';
const TEXT = ['title', 'lead', 'content', 'seo_title', 'seo_description', 'focus_keyword', 'image_alt', 'image_credit'];
const INTL = ['ja', 'fr', 'es', 'de', 'ko'];

// [language, table, slug, reviewed passage, replacement]
$inbound = [
    ['en', 'app_destination', 'cua-van-floating-village',
        'Some remained connected to the sea through fishing, boat services and tourism.</p>',
        'Some remained connected to the sea through fishing, boat services and tourism. Our <a href="/blog/destinations/ha-long-bay-floating-villages.html">history of Ha Long Bay’s floating villages</a> looks at this change, and at Cua Van, Vung Vieng, Ba Hang and Cong Dam, in more detail.</p>'],
    ['vi', 'app_destination', 'lang-chai-cua-van',
        'trong khi một số vẫn gắn bó với biển thông qua các hoạt động dịch vụ và du lịch.</p>',
        'trong khi một số vẫn gắn bó với biển thông qua các hoạt động dịch vụ và du lịch. Bài viết <a href="/vi/blog/hanh-trinh/lang-chai-noi-vinh-ha-long.html">những làng chài nổi trên vịnh Hạ Long</a> kể lại chặng đường này cùng lịch sử Cửa Vạn, Vông Viêng, Ba Hang và Cống Đầm.</p>'],
    ['en', 'app_article', 'ha-long-bay-vs-lan-ha-bay-which-cruise',
        'The Halong Immersion uses its extra day for life on the water:',
        'The Halong Immersion uses its extra day for <a href="/blog/destinations/ha-long-bay-floating-villages.html">life on the water</a>:'],
];

// [language, keyword, intent, page role, note]
$owners = [
    ['en', 'ha long bay floating villages', 'I', 'pillar', 'Also: halong bay floating village, cua van history, vung vieng floating village, floating village relocation 2014. History/culture article 2026-12-01; the place guide /destinations/cua-van-floating-village keeps "cua van floating village".'],
    ['vi', 'làng chài nổi hạ long', 'I', 'pillar', 'Cũng gồm: làng chài vịnh hạ long, lịch sử làng chài cửa vạn, làng chài vông viêng, hát giao duyên hạ long. Bài lịch sử – văn hóa 2026-12-01; trang điểm đến lang-chai-cua-van giữ "làng chài cửa vạn".'],
];

function fail(string $message): never
{
    fwrite(STDERR, "REFUSED: $message\n");
    exit(1);
}

$data = json_decode((string) file_get_contents("$dataDir/floating-villages-20261201.json"), true);
is_array($data) || fail("no data in $dataDir");
$languages = AdLanguage::query()->get()->keyBy('code');
foreach (array_keys($data) as $code) {
    isset($languages[$code]) || fail("language $code missing");
    in_array($languages[$code]->site_status ?? 'public', ['public', 'editing'], true) || fail("language $code is {$languages[$code]->site_status}");
}

// Photos present on disk (they are copied to public/upload before this script runs).
preg_match_all('/src="(\/upload\/[^"]+)"/', implode(' ', array_column($data, 'content')), $m);
foreach (array_unique(array_merge($m[1], array_column($data, 'image_link'))) as $path) {
    is_file(public_path(ltrim($path, '/'))) || fail("photo missing on disk: public$path");
}

// Plan: one row per language, found by (language, slug); category must be the expected one.
$plan = [];
foreach ($data as $code => $f) {
    $lid = (int) $languages[$code]->id;
    $category = DB::table('app_category')->where('language_id', $lid)->where('slug', $f['category'])->first();
    $category || fail("$code: category {$f['category']} not found");
    $row = DB::table('app_article')->where('language_id', $lid)->where('slug', $f['slug'])->first();
    if ($row && (int) $row->category_id !== (int) $category->id) {
        fail("$code: slug {$f['slug']} is taken by #{$row->id} in another category");
    }
    if (!$row) {
        $probe = (object) ['id' => 0, 'language_id' => $lid, 'category_id' => (int) $category->id, 'title' => $f['title'], 'slug' => ''];
        ($error = SlugValidator::check('article', $f['slug'], (array) $probe, 0)) && fail("$code: slug {$f['slug']} refused ($error)");
    }
    $plan[$code] = ['lid' => $lid, 'category' => (int) $category->id, 'row' => $row];
    echo sprintf("%-3s %s  /%s/%s\n", $code, $row ? "exists #{$row->id}" : 'CREATE', $f['category'], $f['slug']);
}
$en = $plan['en']['row'];
foreach (INTL as $code) {
    if ($plan[$code]['row'] && (!$en || (int) ContentTranslations::linkedId('article', (int) $en->id, $plan[$code]['lid']) !== (int) $plan[$code]['row']->id)) {
        fail("$code: #{$plan[$code]['row']->id} exists but is not in the EN article's group — resolve by hand");
    }
}
foreach ($inbound as [$code, $table, $slug, $old, $new]) {
    $target = DB::table($table)->where('language_id', $languages[$code]->id)->where('slug', $slug)->first();
    $count = $target ? substr_count((string) $target->content, $old) : 0;
    $done = $target && str_contains((string) $target->content, $new);
    echo "inbound $code $table/$slug: " . ($done ? 'already linked' : ($count === 1 ? 'ADD LINK' : "SKIP (passage found $count times)")) . "\n";
}
foreach ($owners as [$code, $keyword, $intent]) {
    $existing = DB::table('app_seo_owner')->where('language_id', $languages[$code]->id)->where('keyword_key', KeywordMatcher::normalize($keyword))->where('intent', $intent)->first();
    echo "registry $code \"$keyword\": " . (!$existing ? 'INSERT' : ($existing->status === 'gap' || !$existing->owner_url ? "FILL GAP #{$existing->id}" : "keep #{$existing->id} ({$existing->owner_url})")) . "\n";
}
if (!$apply) {
    echo "\nDry run: nothing written. Re-run with --apply" . ($publish ? ' --publish' : ' [--publish]') . ".\n";
    exit(0);
}

// Backup of everything this run can change.
$backupDir = storage_path('app/floating-villages-backups');
is_dir($backupDir) || mkdir($backupDir, 0775, true);
$backupFile = $backupDir . '/before-' . date('Ymd-His') . '.json';
file_put_contents($backupFile, json_encode([
    'articles' => array_values(array_filter(array_map(fn ($p) => $p['row'] ? (array) $p['row'] : null, $plan))),
    'inbound' => array_map(fn ($i) => (array) DB::table($i[1])->where('language_id', $languages[$i[0]]->id)->where('slug', $i[2])->first(['id', 'language_id', 'slug', 'content']), $inbound),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

$now = now();
$ids = [];
// EN + VI: inserted (or updated) and linked.
foreach (['en', 'vi'] as $code) {
    $f = $data[$code];
    $fields = array_intersect_key($f, array_flip(TEXT)) + ['image_link' => $f['image_link'], 'evidence_status' => 'verified', 'updated_at' => $now, 'updated_by' => ACTOR];
    if ($row = $plan[$code]['row']) {
        DB::table('app_article')->where('id', $row->id)->update($fields);
        $ids[$code] = (int) $row->id;
    } else {
        $ids[$code] = (int) DB::table('app_article')->insertGetId($fields + [
            'language_id' => $plan[$code]['lid'], 'category_id' => $plan[$code]['category'], 'slug' => $f['slug'], 'sub_title' => null,
            'publish_date' => $now, 'is_featured' => 0, 'is_published' => 0, 'created_at' => $now, 'created_by' => ACTOR,
        ]);
    }
}
if ((int) ContentTranslations::linkedId('article', $ids['en'], $plan['vi']['lid']) !== $ids['vi']) {
    ContentTranslations::link('article', [$ids['en'], $ids['vi']], ACTOR, REASON);
}
// Intl: created from EN (group, category, translation_meta), then given their own text and slug.
foreach (INTL as $code) {
    $f = $data[$code];
    $id = $plan[$code]['row'] ? (int) $plan[$code]['row']->id : TranslationFactory::create('article', $ids['en'], $languages[$code], ACTOR, REASON)['id'];
    $category = (int) DB::table('app_article')->where('id', $id)->value('category_id');
    $category === $plan[$code]['category'] || fail("$code #$id: TranslationFactory mapped category #$category, expected #{$plan[$code]['category']}");
    DB::table('app_article')->where('id', $id)->update(array_intersect_key($f, array_flip(TEXT)) + ['image_link' => $f['image_link'], 'evidence_status' => 'verified', 'updated_at' => $now]);
    SlugService::change('article', $id, $f['slug'], REASON, ACTOR);
    Freshness::confirm('article', $id, ACTOR);
    $ids[$code] = $id;
}
// One publication date for the whole group.
$date = DB::table('app_article')->where('id', $ids['en'])->value('publish_date');
DB::table('app_article')->whereIn('id', array_values($ids))->update(['publish_date' => $date]);

if ($publish) {
    DB::table('app_article')->whereIn('id', [$ids['en'], $ids['vi']])->update(['is_published' => 1]);
    $order = ['submit', 'approve_translation', 'approve_seo', 'approve_legal', 'publish'];
    foreach (INTL as $code) {
        $steps = [];
        for ($n = 0; $n < 8; $n++) {
            $state = Workflow::state('article', $ids[$code]);
            $next = current(array_intersect($order, array_column(Workflow::actionsFor('article', $ids[$code]), 'key')));
            if (!$next) {
                $steps[] = ($state['published'] ?? false) ? 'published' : 'stopped at ' . ($state['step'] ?? '?');
                break;
            }
            $steps[] = Workflow::apply('article', $ids[$code], $next, null);
            if ($next === 'publish') {
                break;
            }
        }
        echo "$code #{$ids[$code]} workflow: " . implode(' → ', $steps) . "\n";
    }
}

foreach ($inbound as [$code, $table, $slug, $old, $new]) {
    $target = DB::table($table)->where('language_id', $languages[$code]->id)->where('slug', $slug)->first();
    if ($target && !str_contains((string) $target->content, $new) && substr_count((string) $target->content, $old) === 1) {
        DB::table($table)->where('id', $target->id)->update(['content' => str_replace($old, $new, (string) $target->content), 'updated_at' => $now]);
        echo "inbound $code $table #{$target->id}: linked\n";
    }
}
foreach ($owners as [$code, $keyword, $intent, $role, $note]) {
    $key = KeywordMatcher::normalize($keyword);
    $url = $code === 'vi' ? "/vi/blog/{$data[$code]['category']}/{$data[$code]['slug']}.html" : "/blog/{$data[$code]['category']}/{$data[$code]['slug']}.html";
    $values = ['keyword' => $keyword, 'owner_url' => $url, 'owner_type' => 'article', 'owner_ref' => $ids[$code], 'page_role' => $role,
        'cluster' => 'Ha Long Bay culture & heritage', 'status' => 'active', 'note' => $note, 'updated_at' => $now, 'updated_by' => ACTOR];
    $existing = DB::table('app_seo_owner')->where('language_id', $languages[$code]->id)->where('keyword_key', $key)->where('intent', $intent)->first();
    if (!$existing) {
        DB::table('app_seo_owner')->insert($values + ['language_id' => $languages[$code]->id, 'keyword_key' => $key, 'intent' => $intent, 'created_at' => $now, 'created_by' => ACTOR]);
    } elseif ($existing->status === 'gap' || !$existing->owner_url) {
        DB::table('app_seo_owner')->where('id', $existing->id)->update($values);
    }
}

foreach ($ids as $code => $id) {
    $r = DB::table('app_article')->where('id', $id)->first(['slug', 'is_published', 'publish_date']);
    echo sprintf("%-3s #%-4d %-36s published=%d  %s\n", $code, $id, $r->slug, $r->is_published, $r->publish_date);
}
$sent = FrontendRevalidator::send(array_merge(['content', 'articles', 'destinations'], array_map(fn ($id) => "article:$id", array_values($ids))), true);
echo "Backup: $backupFile. Revalidate: " . ($sent ? 'sent' : 'NOT sent (POST the tags content, articles, destinations by hand)') . "\n";
