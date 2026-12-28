<?php

declare(strict_types=1);

/**
 * Plays agents that send the hooks of real ones to the second journal, and prints how long they wait in milliseconds:
 * php tests/Hooks/play-agents.php <agents> <seconds> [seed] [working, rushing or talked-to] [new or known]
 *
 * Known agents are those that worked last in a journal whose database was copied, with all they have there.
 *
 * The same seed gives the same load. Rushing agents make no pause, so the hooks a second say what the journal can take.
 */

use Illuminate\Contracts\Console\Kernel;
use Tests\Hooks\AgentCrowd;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$application = require $root.'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

[, $agentCount, $seconds] = array_map(intval(...), $_SERVER['argv']);

$crowd = $application->make(AgentCrowd::class);

$seed = (int) ($_SERVER['argv'][3] ?? 1);

if (($_SERVER['argv'][5] ?? 'new') === 'known') {
    $crowd->gatherKnown($agentCount, $seed);
} else {
    $crowd->gather($agentCount, $seed);
}

$pace = $_SERVER['argv'][4] ?? 'working';

$crowd->work($seconds, isRushing: $pace === 'rushing', getsMessages: $pace === 'talked-to');

echo $crowd->report();
