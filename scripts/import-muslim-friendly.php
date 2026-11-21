<?php
/**
 * Muslim-friendly cruises (2026-11-21): the food guide and the Ha Long Halal food guide in EN + VI, their translation links, and the SEO keyword
 * registry rows for the new landing page (/muslim-friendly-cruises, /vi/du-thuyen-than-thien-voi-nguoi-hoi-giao).
 *
 *   php scripts/import-muslim-friendly.php                 dry run: what would be created / updated / left unchanged
 *   php scripts/import-muslim-friendly.php --apply         write (one transaction, JSON backup first), then revalidate
 *   php scripts/import-muslim-friendly.php --apply --publish   same, and publish the articles (default: draft)
 *   php scripts/import-muslim-friendly.php --only=halong --apply   only one article pair (food | halong)
 *   CMS_ROOT=/var/www/html php /tmp/import-muslim-friendly.php --data=/tmp/muslim-friendly --apply
 *
 * Idempotent: articles are matched by (language, slug). A new slug is inserted; an existing one is updated only in
 * the managed fields below when they differ (title, SEO, lead, content, cover); is_published changes only with
 * --publish, and is never set back to draft. Categories are looked up by slug, never by id. Registry rows are
 * matched by (language, keyword_key, intent): a "gap" row gets its owner filled; an existing owned row is left
 * alone and reported. The cover photo must already be in /upload (see the report's deployment steps).
 */

use App\Services\Content\ContentTranslations;
use App\Services\Seo\KeywordMatcher;
use App\Support\FrontendRevalidator;
use Illuminate\Support\Facades\DB;

$root = getenv('CMS_ROOT') ?: __DIR__ . '/..';
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$options = getopt('', ['apply', 'publish', 'data:', 'only:']);
$apply = isset($options['apply']);
$publish = isset($options['publish']);
$dataDir = rtrim($options['data'] ?? $root . '/database/data/muslim-friendly', '/');

const PHO_COVER = '/upload/2026/11/21/vietnamese-pho-bo-beef-noodle-soup.jpg';
const HALONG_COVER = '/upload/2026/10/21/toan-canh-vinh-ha-long-tu-dinh-dao-ti-top.jpg';
const MANAGED = ['title', 'seo_title', 'seo_description', 'focus_keyword', 'lead', 'content', 'image_link', 'image_alt', 'image_credit', 'evidence_status'];

// Article pairs: key "{pair}:{lang}". The EN and VI article of a pair are linked as translations.
$articles = [
    'food:en' => [
        'category' => 'travel-tips',
        'slug' => 'is-vietnamese-food-halal',
        'file' => 'is-vietnamese-food-halal.en.html',
        'title' => 'Is Vietnamese Food Halal? A Guide for Muslim Travelers',
        'seo_title' => 'Is Vietnamese Food Halal? Pho, Banh Mi & Travel Tips',
        'seo_description' => 'Is pho Halal? What about banh mi? A practical guide for Muslim travellers in Vietnam: what to check, what to ask, and how to plan Halal meals on a cruise.',
        'focus_keyword' => 'is pho halal',
        'lead' => 'Vietnamese food is not automatically Halal, and not automatically off-limits either. It depends on where the meat comes from, what goes into the broth and sauces, and how the kitchen prepares it. Here is what to check with pho, banh mi and other favourites.',
        'image_link' => PHO_COVER,
        'image_alt' => 'A bowl of beef pho with rice noodles, sliced beef and fresh herbs, with a basket of mint and lime on the side',
        'image_credit' => 'Photo: Andy Li, CC0, via Wikimedia Commons',
    ],
    'food:vi' => [
        'category' => 'hanh-trinh',
        'slug' => 'am-thuc-viet-nam-co-halal-khong',
        'file' => 'am-thuc-viet-nam-co-halal-khong.vi.html',
        'title' => 'Ẩm Thực Việt Nam Có Halal Không? Hướng Dẫn Cho Du Khách Hồi Giáo',
        'seo_title' => 'Ẩm thực Việt Nam có Halal không? Phở, bánh mì và lưu ý',
        'seo_description' => 'Phở, bánh mì có Halal không? Những điều cần kiểm tra về nguồn gốc thịt, nước dùng, cách chế biến và cách sắp xếp bữa ăn Halal khi đi du thuyền Hạ Long.',
        'focus_keyword' => 'ẩm thực việt nam có halal không',
        'lead' => 'Ẩm thực Việt Nam không mặc nhiên là Halal, nhưng cũng không phải món nào cũng cấm kỵ. Điều quyết định là nguồn gốc thịt, nguyên liệu nấu nước dùng, nước sốt và cách nhà bếp chế biến. Dưới đây là những điều cần kiểm tra với phở, bánh mì và các món quen thuộc.',
        'image_link' => PHO_COVER,
        'image_alt' => 'Bát phở bò với bánh phở, thịt bò thái lát và rau thơm, bên cạnh rổ rau húng và chanh',
        'image_credit' => 'Ảnh: Andy Li, CC0, qua Wikimedia Commons',
    ],
    'halong:en' => [
        'category' => 'travel-tips', // moved from destinations by the owner in the admin (2026-11-21)
        'slug' => 'halal-food-in-halong-bay',
        'file' => 'halal-food-in-halong-bay.en.html',
        'title' => 'Halal Food in Ha Long Bay: A Guide for Muslim Travelers',
        'seo_title' => 'Halal Food in Ha Long Bay: Restaurants & Cruise Dining',
        'seo_description' => 'Where to find Halal food in Ha Long, what to check with local seafood such as squid cakes, and how to arrange Halal meals on a Ha Long Bay or Lan Ha Bay cruise.',
        'focus_keyword' => 'halal food halong bay',
        'lead' => 'Halal food is available in Ha Long, but options are more limited than in Hanoi. Where to look around Bai Chay, what to ask about local seafood, and how to arrange Halal meals before a Ha Long Bay or Lan Ha Bay cruise.',
        'image_link' => HALONG_COVER,
        'image_alt' => 'Panoramic view of Ha Long Bay from the summit of Ti Top Island, with limestone islands and boats on calm water',
        'image_credit' => null,
    ],
    'halong:vi' => [
        'category' => 'hanh-trinh',
        'slug' => 'am-thuc-halal-tai-ha-long',
        'file' => 'am-thuc-halal-tai-ha-long.vi.html',
        'title' => 'Ẩm Thực Halal Tại Hạ Long: Hướng Dẫn Cho Du Khách Hồi Giáo',
        'seo_title' => 'Ăn Uống Halal Tại Hạ Long: Nhà Hàng & Du Thuyền',
        'seo_description' => 'Tìm đồ ăn Halal ở Hạ Long, những lưu ý với hải sản và chả mực, cách chuẩn bị bữa ăn Halal trên du thuyền vịnh Hạ Long, vịnh Lan Hạ cho du khách Hồi giáo.',
        'focus_keyword' => 'ẩm thực halal hạ long',
        'lead' => 'Hạ Long có lựa chọn ăn uống Halal, nhưng không nhiều như Hà Nội. Nên tìm ở đâu quanh Bãi Cháy, cần hỏi gì về hải sản địa phương và chuẩn bị bữa ăn Halal thế nào trước chuyến du thuyền vịnh Hạ Long, vịnh Lan Hạ.',
        'image_link' => HALONG_COVER,
        'image_alt' => 'Toàn cảnh vịnh Hạ Long nhìn từ đỉnh đảo Ti Tốp, với những đảo đá vôi và tàu thuyền trên mặt nước yên bình',
        'image_credit' => null,
    ],
];

// --only=halong: only that article pair (and its registry rows), so admin edits to the other articles are left alone.
if (isset($options['only'])) {
    $articles = array_filter($articles, fn ($key) => str_starts_with($key, $options['only'] . ':'), ARRAY_FILTER_USE_KEY);
    $articles || fail("no article pair {$options['only']}");
}

// [keyword, intent, owner (path or article:{pair}:{lang}), type, role, cluster, note]
$owners = [
    'en' => [
        ['ha long bay halal cruise', 'C', '/muslim-friendly-cruises', 'page', 'pillar', 'Halal & Muslim travel', 'Also: halal cruise halong bay, halal halong bay cruise, muslim friendly cruise, halong bay cruise halal food. Landing page 2026-11-21.'],
        ['is pho halal', 'I', 'article:food:en', 'article', 'detail', 'Halal & Muslim travel', 'Also: halal banh mi, halal vietnamese food, is vietnamese food halal, halal food vietnam, halal food hanoi, muslim travel vietnam. Food guide 2026-11-21; must not target "halal cruise halong bay".'],
        ['halal food halong bay', 'I', 'article:halong:en', 'article', 'detail', 'Halal & Muslim travel', 'Also: halong bay halal food, halal restaurants in halong, halal food on halong bay cruise (informational). Destination guide 2026-11-21; the commercial cruise intent stays with /muslim-friendly-cruises.'],
    ],
    'vi' => [
        ['du thuyền hạ long thân thiện với khách hồi giáo', 'C', '/vi/du-thuyen-than-thien-voi-nguoi-hoi-giao', 'page', 'pillar', 'Halal & Muslim travel', 'Cũng gồm: du thuyền halal hạ long, du thuyền halal. Landing page 2026-11-21.'],
        ['ẩm thực việt nam có halal không', 'I', 'article:food:vi', 'article', 'detail', 'Halal & Muslim travel', 'Cũng gồm: phở có halal không, bánh mì halal. Bài hướng dẫn 2026-11-21.'],
        ['ẩm thực halal hạ long', 'I', 'article:halong:vi', 'article', 'detail', 'Halal & Muslim travel', 'Cũng gồm: nhà hàng halal hạ long, ăn halal trên du thuyền hạ long (thông tin). Bài điểm đến 2026-11-21.'],
    ],
];

function fail(string $message): never
{
    fwrite(STDERR, "ERROR: $message\n");
    exit(1);
}

$languages = DB::table('ad_language')->pluck('id', 'code')->map(fn ($id) => (int) $id)->all();
foreach (['en', 'vi'] as $code) {
    $languages[$code] ?? fail("language $code missing");
}

$plan = ['insert' => [], 'update' => [], 'unchanged' => [], 'owners' => []];
$backup = ['articles' => [], 'owners' => []];
$now = now()->format('Y-m-d H:i:s');

foreach ($articles as $code => $a) {
    $languageId = $languages[explode(':', $code)[1]];
    $category = DB::table('app_category')->where('language_id', $languageId)->where('slug', $a['category'])->first();
    $category ?? fail("category {$a['category']} ($code) missing");
    $html = @file_get_contents("$dataDir/{$a['file']}");
    $html === false && fail("missing $dataDir/{$a['file']}");
    $content = safe_html(trim($html));
    // safe_html must keep the structure: same number of headings, paragraphs and links as the source file.
    foreach (['<h2', '<h3', '<p>', '<a '] as $tag) {
        if (substr_count($content, $tag) !== substr_count($html, $tag)) {
            fail("$code: safe_html changed the count of $tag (" . substr_count($html, $tag) . ' → ' . substr_count($content, $tag) . ')');
        }
    }
    mb_strlen($a['seo_title']) <= 65 || fail("$code seo_title over 65 characters");
    $fields = [
        'title' => $a['title'], 'seo_title' => $a['seo_title'], 'seo_description' => $a['seo_description'],
        'focus_keyword' => $a['focus_keyword'], 'lead' => $a['lead'], 'content' => $content, 'image_link' => $a['image_link'],
        'image_alt' => $a['image_alt'], 'image_credit' => $a['image_credit'], 'evidence_status' => 'verified',
    ];
    $row = DB::table('app_article')->where('language_id', $languageId)->where('slug', $a['slug'])->first();
    if (!$row) {
        $plan['insert'][$code] = $fields + [
            'language_id' => $languageId, 'category_id' => (int) $category->id, 'slug' => $a['slug'], 'sub_title' => null,
            'publish_date' => $now, 'is_featured' => 0, 'is_published' => $publish ? 1 : 0,
            'created_at' => $now, 'created_by' => 1, 'updated_at' => $now, 'updated_by' => 1,
        ];
        continue;
    }
    $changes = array_filter($fields, fn ($value, $key) => (string) $row->$key !== (string) $value, ARRAY_FILTER_USE_BOTH);
    if ((int) $row->category_id !== (int) $category->id) {
        $changes['category_id'] = (int) $category->id;
    }
    if ($publish && !(int) $row->is_published) {
        $changes['is_published'] = 1;
    }
    if ($changes) {
        $plan['update'][$code] = ['id' => (int) $row->id, 'changes' => $changes];
        $backup['articles'][] = (array) $row;
    } else {
        $plan['unchanged'][$code] = (int) $row->id;
    }
}

foreach ($owners as $code => $rows) {
    foreach ($rows as [$keyword, $intent, $owner, $type, $role, $cluster, $note]) {
        if (isset($options['only']) && !str_starts_with($owner, 'article:' . $options['only'] . ':')) {
            continue;
        }
        $key = KeywordMatcher::normalize($keyword);
        $existing = DB::table('app_seo_owner')->where('language_id', $languages[$code])->where('keyword_key', $key)->where('intent', $intent)->first();
        $plan['owners'][] = compact('code', 'keyword', 'key', 'intent', 'owner', 'type', 'role', 'cluster', 'note') + ['existing' => $existing];
        if ($existing) {
            $backup['owners'][] = (array) $existing;
        }
    }
}

// Report
foreach ($plan['insert'] as $code => $f) {
    echo "article $code: INSERT {$articles[$code]['slug']} (" . ($f['is_published'] ? 'published' : 'draft') . ', ' . mb_strlen(strip_tags($f['content'])) . " chars of text)\n";
}
foreach ($plan['update'] as $code => $u) {
    echo "article $code: UPDATE #{$u['id']} " . implode(', ', array_keys($u['changes'])) . "\n";
}
foreach ($plan['unchanged'] as $code => $id) {
    echo "article $code: unchanged #$id\n";
}
foreach ($plan['owners'] as $o) {
    $state = !$o['existing'] ? 'INSERT' : ($o['existing']->status === 'gap' || !$o['existing']->owner_url ? 'FILL GAP #' . $o['existing']->id : 'keep #' . $o['existing']->id . ' (owned by ' . $o['existing']->owner_url . ')');
    echo "registry {$o['code']}: $state  \"{$o['keyword']}\" → {$o['owner']}\n";
}

$ownerWrites = array_filter($plan['owners'], fn ($o) => !$o['existing'] || $o['existing']->status === 'gap' || !$o['existing']->owner_url);
$nothing = !$plan['insert'] && !$plan['update'] && !$ownerWrites;

if (!$apply) {
    echo "\nDry run: nothing written. Re-run with --apply" . ($publish ? ' --publish' : '') . ".\n";
    exit(0);
}

if ($nothing) {
    echo "\nNothing to write.\n";
    exit(0);
}

$dir = storage_path('app/muslim-friendly-import-backups');
is_dir($dir) || mkdir($dir, 0775, true);
$backupFile = $dir . '/before-' . date('Ymd-His') . '.json';
file_put_contents($backupFile, json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

$ids = DB::transaction(function () use ($plan, $articles, $languages, $now) {
    $ids = [];
    foreach ($plan['insert'] as $code => $fields) {
        $ids[$code] = (int) DB::table('app_article')->insertGetId($fields);
    }
    foreach ($plan['update'] as $code => $u) {
        DB::table('app_article')->where('id', $u['id'])->update($u['changes'] + ['updated_at' => $now, 'updated_by' => 1]);
        $ids[$code] = $u['id'];
    }
    foreach ($plan['unchanged'] as $code => $id) {
        $ids[$code] = $id;
    }
    foreach ($plan['owners'] as $o) {
        $ref = str_starts_with($o['owner'], 'article:') ? substr($o['owner'], strlen('article:')) : null;
        $ownerUrl = $ref
            ? ($o['code'] === 'vi' ? '/vi/blog/' : '/blog/') . $articles[$ref]['category'] . '/' . $articles[$ref]['slug'] . '.html'
            : $o['owner'];
        $ownerRef = $ref ? $ids[$ref] : null;
        $values = [
            'keyword' => $o['keyword'], 'owner_url' => $ownerUrl, 'owner_type' => $o['type'], 'owner_ref' => $ownerRef,
            'page_role' => $o['role'], 'cluster' => $o['cluster'], 'status' => 'active', 'note' => $o['note'], 'updated_at' => $now, 'updated_by' => 1,
        ];
        if (!$o['existing']) {
            DB::table('app_seo_owner')->insert($values + ['language_id' => $languages[$o['code']], 'keyword_key' => $o['key'], 'intent' => $o['intent'], 'created_at' => $now, 'created_by' => 1]);
        } elseif ($o['existing']->status === 'gap' || !$o['existing']->owner_url) {
            DB::table('app_seo_owner')->where('id', $o['existing']->id)->update($values);
        }
    }

    return $ids;
});

// The EN and VI article of each pair are translations of each other (language switcher, hreflang).
foreach (array_unique(array_map(fn ($key) => explode(':', $key)[0], array_keys($articles))) as $pair) {
    [$en, $vi] = [$ids["$pair:en"], $ids["$pair:vi"]];
    if (ContentTranslations::linkedId('article', $en, $languages['vi']) !== $vi) {
        ContentTranslations::link('article', [$en, $vi], 1, "Muslim-friendly $pair article EN/VI (import-muslim-friendly.php)");
        echo "linked article #$en (en) ↔ #$vi (vi)\n";
    }
}

$sent = FrontendRevalidator::send(array_merge(['content', 'articles'], array_map(fn ($id) => "article:$id", array_values($ids))));
echo "Written. Backup: $backupFile. Revalidate: " . ($sent ? 'sent' : 'NOT sent (POST the tags content, articles by hand)') . "\n";
