<?php

declare(strict_types=1);

/*
 * Plays a recording of record-minute.php on the second journal of start-journal.sh, in its container of the app:
 *   php tests/Hooks/play-minute.php play <recording>, which prints what each request took
 *   php tests/Hooks/play-minute.php report <what it printed> <counts: name=value> <where all of it is kept> [<that of an earlier version>]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Redis\Factory;
use Tests\Hooks\CountWorkProvider;
use Tests\Hooks\MinutePlayer;
use Tests\Hooks\MinuteReport;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$read = static fn (string $file): array => json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

[, $work, $file] = $_SERVER['argv'];

$counted = $application->make(Factory::class)->connection();

if (in_array($work, ['stream', 'recorded'], true)) {
    $counted->del(CountWorkProvider::KEY);

    $played = $application->make(MinutePlayer::class)->play($read($file), $work === 'stream');

    echo json_encode($played, JSON_THROW_ON_ERROR);

    return;
}

[, , , $counts, $kept] = $_SERVER['argv'];

$now = [
    ...$read($file),
    'counts' => parse_ini_file($counts, scanner_mode: INI_SCANNER_RAW),
    'work' => array_map(intval(...), $counted->hgetall(CountWorkProvider::KEY)),
];

file_put_contents($kept, json_encode($now, JSON_THROW_ON_ERROR));

echo new MinuteReport($now, isset($_SERVER['argv'][5]) ? $read($_SERVER['argv'][5]) : [])->text();
