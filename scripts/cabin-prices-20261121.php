<?php

/**
 * Official cabin fares, owner price list of 2026-11-21 (VND, per cabin, 1 or 2 guests; both ships).
 *
 *   Serenity Deluxe        14,000,000 (2D1N)   28,000,000 (3D2N)
 *   Ocean Breeze Premium   16,000,000          32,000,000   (list name "Ocean Breeze Premier")
 *   Royal Romance Suite    35,000,000          70,000,000
 *   Imperial Suite         60,000,000         120,000,000   (list name "Presidential Suite")
 *
 * English rows are priced in USD at the owner's rate of 26,000 VND, rounded to the nearest 10 USD (owner 2026-11-21). A cabin whose base
 * capacity was 3 (EN Imperial Suite) is set to base 2 (owner 2026-11-22), so supplements are the same in EN and VI. Test prices on facility rows (restaurants etc.) are removed.
 *
 * Usage (inside the CMS container): php artisan tinker --execute='require "scripts/cabin-prices-20261121.php";'
 * Set CABIN_PRICES_APPLY=1 to write; otherwise it prints the plan only. A JSON backup of app_cabin_price is
 * written to storage/app/content-patch-backups/ before any change.
 */

use Illuminate\Support\Facades\DB;

$rate = 26000;
$fares = [
    'Serenity Deluxe' => [2 => 14000000, 3 => 28000000],
    'Ocean Breeze Premium' => [2 => 16000000, 3 => 32000000],
    'Royal Romance Suite' => [2 => 35000000, 3 => 70000000],
    'Imperial Suite' => [2 => 60000000, 3 => 120000000],
];
$apply = getenv('CABIN_PRICES_APPLY') === '1';
// Owner 2026-11-22: every cabin is priced for 2 guests. EN Imperial Suite rows still had base capacity 3 (VI: 2), so a
// third guest there paid a fixed 1.5x fare whatever their age; at base 2 the supplements match VI (adult 50%,
// child 6-12 37.5%, 2-5 25%). Occupancy limits (occupancy_limits, "4+4") are unchanged.
$baseCapacity = 2;

$cabins = DB::table('app_cabin as c')
    ->join('ad_language as l', 'l.id', '=', 'c.language_id')
    ->whereIn('l.code', ['en', 'vi'])
    ->whereNotNull('c.cabin_class')
    ->where('c.cruise_id', '>', 0)
    ->get(['c.id', 'c.name', 'c.capacity', 'c.cruise_id', 'l.code']);

$rows = [];
foreach ($cabins as $c) {
    $fare = $fares[trim($c->name)] ?? null;
    if ($fare === null) {
        throw new RuntimeException("No fare for cabin #{$c->id} {$c->name}");
    }
    foreach ($fare as $duration => $vnd) {
        $base = $c->code === 'en' ? round($vnd / $rate, -1) : $vnd;
        $guests = [1 => $base, 2 => $base];
        if (min((int) $c->capacity, $baseCapacity) >= 3) {
            $guests[3] = $c->code === 'en' ? round($base * 1.5, -1) : $base * 1.5;
        }
        foreach ($guests as $guest => $price) {
            $rows[] = ['cabin_id' => (int) $c->id, 'duration' => $duration, 'guest' => $guest, 'price' => $price];
        }
    }
    printf("#%d %s %s cruise %d cap %d: %s\n", $c->id, $c->code, $c->name, $c->cruise_id, $c->capacity,
        implode(' | ', array_map(fn ($r) => "{$r['duration']}d/{$r['guest']}g {$r['price']}", array_filter($rows, fn ($r) => $r['cabin_id'] === (int) $c->id))));
}
if (count($cabins) !== 16) {
    throw new RuntimeException('Expected 16 cabins (4 types x 2 ships x en/vi), found ' . count($cabins));
}

$cabinIds = $cabins->pluck('id')->map(fn ($id) => (int) $id)->all();
$facilityIds = DB::table('app_cabin_price as p')->join('app_cabin as c', 'c.id', '=', 'p.cabin_id')
    ->whereNull('c.cabin_class')->distinct()->pluck('p.cabin_id')->map(fn ($id) => (int) $id)->all();
echo 'Facility rows with test prices to clear: ' . implode(',', $facilityIds) . "\n";

if (!$apply) {
    echo "Dry run. Set CABIN_PRICES_APPLY=1 to write.\n";
    return;
}

$dir = storage_path('app/content-patch-backups');
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$backup = $dir . '/app_cabin_price-before-20261121-' . date('His') . '.json';
file_put_contents($backup, json_encode(['app_cabin_price' => DB::table('app_cabin_price')->get(), 'capacity' => DB::table('app_cabin')->whereIn('id', $cabinIds)->pluck('capacity', 'id')], JSON_PRETTY_PRINT));
echo "Backup: {$backup}\n";

$recap = $cabins->filter(fn ($c) => (int) $c->capacity > $baseCapacity)->pluck('id')->map(fn ($id) => (int) $id)->all();
echo 'Base capacity -> ' . $baseCapacity . ' for cabins: ' . (implode(',', $recap) ?: 'none') . "\n";
DB::transaction(function () use ($cabinIds, $facilityIds, $rows, $recap, $baseCapacity) {
    if ($recap !== []) {
        DB::table('app_cabin')->whereIn('id', $recap)->update(['capacity' => $baseCapacity, 'updated_at' => now()]);
    }
    DB::table('app_cabin_price')->whereIn('cabin_id', array_merge($cabinIds, $facilityIds))->delete();
    DB::table('app_cabin_price')->insert($rows);
});
echo 'Written ' . count($rows) . " price rows.\n";
