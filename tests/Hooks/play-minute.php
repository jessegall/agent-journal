<?php

declare(strict_types=1);

/*
 * Plays a recording of record-minute.php on the second journal of start-journal.sh, from its playback container:
 *   php tests/Hooks/play-minute.php play <recording>, which prints what each request took
 *   php tests/Hooks/play-minute.php report <what it printed> <folder with the readings> <where all of it is kept> <name of the recording>
 *       [<that of an earlier version>]
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Redis\Factory;
use Tests\Hooks\Counting\CountWorkProvider;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Hooks\Counting\WorkReadings;
use Tests\Hooks\MinuteHooks;
use Tests\Hooks\MinutePlayer;
use Tests\Hooks\MinuteReport;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

// What the player asks for itself is no work of the journal.
putenv(CountWorkProvider::PLAYER.'=yes');

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$read = static fn (string $file): array => json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

[, $work, $file] = $_SERVER['argv'];

$counted = $application->make(Factory::class)->connection();

if (in_array($work, ['stream', 'recorded'], true)) {
    $counted->del(WorkCounts::KEY);

    $played = $application->make(MinutePlayer::class)->play($read($file), $work === 'stream');

    echo json_encode($played, JSON_THROW_ON_ERROR);

    return;
}

[, , , $readings, $kept, $recording] = $_SERVER['argv'];

$counted = array_map(intval(...), $counted->hgetall(WorkCounts::KEY));

$played = $read($file);

$now = [
    ...$played,
    'recording' => $recording,
    'missingHooks' => $application->make(MinuteHooks::class)->missing($played['expected']),
    'counts' => parse_ini_file("{$readings}/counts.ini", scanner_mode: INI_SCANNER_RAW),
    'work' => new WorkReadings("{$readings}/before", "{$readings}/after")->workWith($counted),
];

file_put_contents($kept, json_encode($now, JSON_THROW_ON_ERROR));

echo new MinuteReport($now, isset($_SERVER['argv'][6]) ? $read($_SERVER['argv'][6]) : [])->text();
