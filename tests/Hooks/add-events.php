<?php

declare(strict_types=1);

use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Tests\Hooks\AgentCrowd;
use Tests\Hooks\PlayedAgent;
use Tests\Support\SeedsHookEvents;

/**
 * Makes agents and has hooks of each wait, as if they had got their response already:
 *   php tests/Hooks/add-events.php <agents> <hooks of each> <seed>
 */

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $agents, $hooks, $seed] = array_map(intval(...), $_SERVER['argv']);

$newest = DriverRun::query()->max('id') ?? '';

$app->make(AgentCrowd::class)->gather($agents, $seed);

$seeder = new class
{
    use SeedsHookEvents;
};
$runs = DriverRun::query()->where('id', '>', $newest)->get()->all();
$players = array_map(static fn (DriverRun $run): PlayedAgent => new PlayedAgent($run->id, $seed), $runs);

for ($round = 1; $round <= $hooks; $round++) {
    foreach ($runs as $index => $run) {
        $event = new HookEvent((string) Str::ulid(), $run->id, $players[$index]->nextHook(), HookResponse::neutral());

        $seeder->seedHookEvent($run->actor_id, $event);
    }
}

echo $agents * $hooks, " hooks wait\n";
