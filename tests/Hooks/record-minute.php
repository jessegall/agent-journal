<?php

declare(strict_types=1);

/*
 * Writes what real agents did in a while as a recording for play-minute.php; record-round.sh gives it what it needs:
 *   php tests/Hooks/record-minute.php <hooks of the agents, as JSON> <log of the front door> <from> <seconds>
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Tests\Hooks\MinuteRecorder;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

[, $hooks, $doorLog, $from, $seconds] = $_SERVER['argv'];

$agents = json_decode((string) file_get_contents($hooks), true, flags: JSON_THROW_ON_ERROR);
$recorder = new MinuteRecorder(Carbon::parse($from), (int) $seconds);

echo json_encode($recorder->record($agents, $doorLog), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
