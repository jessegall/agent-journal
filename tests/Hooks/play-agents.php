<?php

declare(strict_types=1);

/**
 * Plays agents at work in the second journal of this folder: each sends the hooks a real one sends, one after the other,
 * and waits for every answer. Prints how long they waited, in milliseconds.
 *
 *   php tests/Hooks/play-agents.php <agents> <seconds> [seed]
 *
 * Of every eight steps four are shell commands, three are tools of the journal and one reads a file, as counted in a busy
 * hour. The pauses come from the seed, so the same numbers give the same load.
 */

use Illuminate\Contracts\Console\Kernel;
use Tests\Hooks\AgentCrowd;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

[, $agentCount, $seconds] = array_map(intval(...), $_SERVER['argv']);

$crowd = $application->make(AgentCrowd::class);

$crowd->gather($agentCount);
$crowd->work($seconds, seed: (int) ($_SERVER['argv'][3] ?? 1));

echo $crowd->report();
