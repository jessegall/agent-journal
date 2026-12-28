<?php

declare(strict_types=1);

/*
 * Writes what real agents did in a while as a recording for play-minute.php:
 *   php tests/Hooks/record-minute.php <folder of the runs> <list: run id|actor id> <log of the front door> <from> <seconds>
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Tests\Hooks\MinuteRecorder;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

[, $chats, $list, $doorLog, $from, $seconds] = $_SERVER['argv'];

$actors = [];

foreach (file($list, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    [$runId, $actorId] = explode('|', $line);

    $actors[$runId] = $actorId;
}

$recorder = new MinuteRecorder($chats, Carbon::parse($from), (int) $seconds);

echo json_encode($recorder->record($actors, $doorLog), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
