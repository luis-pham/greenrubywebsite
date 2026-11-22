<?php

/**
 * Cabin descriptions (2026-11-22, owner "sửa hết luôn"): EN/VI/JA called it Green Ruby's top suite,
 * but the Imperial Suite (120 m², "Signature Suite") is. VI also mixed English ("panorama", "effortless") and
 * repeated the whole amenity list that the page already shows beside the text. ES/FR/DE/KO are fine.
 *
 * Guarded: a row changes only if it still holds the expected old text. JSON backup first.
 * Usage: php artisan tinker --execute='require "scripts/cabin-copy-20261122.php";' (ROYAL_COPY_APPLY=1 writes)
 */

use Illuminate\Support\Facades\DB;

$apply = getenv('ROYAL_COPY_APPLY') === '1';
// [language, cabin name, old text (must occur exactly once), new text, replace the whole description?]
$edits = [
    ['en', 'Royal Romance Suite',
        'Green Ruby’s premier suite, featuring panoramic bay views, a premium Jacuzzi bathtub, a spacious private terrace, and dedicated butler service for an effortlessly luxurious experience.',
        'A romantic suite at the bow of the upper deck, with panoramic bay views, a premium Jacuzzi bathtub, a spacious private terrace and dedicated butler service for an effortlessly luxurious stay.', false],
    ['ja', 'Royal Romance Suite', 'Green Rubyの上級スイートです。', 'アッパーデッキ前方に位置するロマンティックなスイートです。', false],
    // VI: every description also carried the full amenity list (shown beside it on the page); Serenity had only the list.
    ['vi', 'Royal Romance Suite', 'Suite hàng đầu của Green Ruby với tầm nhìn đại dương panorama',
        'Suite lãng mạn ở mũi boong trên, với tầm nhìn toàn cảnh vịnh, bồn tắm Jacuzzi cao cấp, sân hiên riêng rộng rãi và dịch vụ quản gia riêng, để mỗi khoảnh khắc trên vịnh đều thư thái và trọn vẹn.', true],
    ['vi', 'Imperial Suite', 'Suite biểu tượng của Green Ruby với tầm nhìn toàn cảnh vịnh rộng mở',
        'Suite biểu tượng của Green Ruby với tầm nhìn toàn cảnh vịnh rộng mở, bồn Jacuzzi cao cấp ngoài ban công, khu ăn uống và quầy bar riêng trong phòng, sân hiên rộng lớn và dịch vụ quản gia riêng cho một kỳ nghỉ xa hoa trọn vẹn.', true],
    ['vi', 'Ocean Breeze Premium', 'Không gian nghỉ dưỡng thoáng sáng và yên tĩnh',
        'Không gian nghỉ dưỡng thoáng sáng và yên tĩnh với ban công riêng nhìn ra vịnh từ tầng cao, bồn tắm và buồng tắm vòi sen riêng biệt, đưa vẻ đẹp của vịnh đến gần hơn với kỳ lưu trú của bạn.', true],
    ['vi', 'Serenity Deluxe', 'Ban công riêng · Cửa sổ toàn cảnh nhìn ra vịnh',
        'Cabin ấm cúng và thanh lịch với ban công riêng nhìn ra vịnh, bồn tắm và buồng tắm vòi sen riêng biệt cho một kỳ nghỉ thư thái.', true],
];

$rows = DB::table('app_cabin as c')->join('ad_language as l', 'l.id', '=', 'c.language_id')
    ->whereIn('l.code', ['en', 'ja', 'vi'])->whereNotNull('c.cabin_class')->where('c.cruise_id', '>', 0)
    ->get(['c.id', 'c.name', 'l.code', 'c.content']);

$changes = [];
foreach ($rows as $r) {
    foreach ($edits as [$code, $name, $old, $newText, $whole]) {
        if ($r->code !== $code || trim($r->name) !== $name) {
            continue;
        }
        $content = (string) $r->content;
        if (substr_count($content, $old) !== 1 || ($whole && trim($content) === $newText)) {
            echo "SKIP #{$r->id} {$r->code} {$name}: expected text not found exactly once (already edited?)\n";
            continue;
        }
        $changes[$r->id] = $whole ? $newText : str_replace($old, $newText, $content);
        echo "#{$r->id} {$r->code} {$name}: " . mb_substr($changes[$r->id], 0, 90) . "…\n";
    }
}

if (!$apply || $changes === []) {
    echo $apply ? "Nothing to change.\n" : "Dry run. Set ROYAL_COPY_APPLY=1 to write.\n";
    return;
}
$dir = storage_path('app/content-patch-backups');
is_dir($dir) || mkdir($dir, 0775, true);
$backup = $dir . '/cabin-copy-before-20261122-' . date('His') . '.json';
file_put_contents($backup, json_encode(DB::table('app_cabin')->whereIn('id', array_keys($changes))->get(['id', 'content']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "Backup: {$backup}\n";
DB::transaction(function () use ($changes) {
    foreach ($changes as $id => $content) {
        DB::table('app_cabin')->where('id', $id)->update(['content' => $content, 'updated_at' => now()]);
    }
});
echo 'Updated ' . count($changes) . " rows.\n";
