<?php

declare(strict_types=1);

// Says which of the folders of chats on a user's machine the journal is done with, and whose files in containers its own
// round would remove, for preview.sh beside it. It asks the classes of the rounds, in a transaction that may only read.
// The names come in on the standard input, as the round of a machine sends them.

use App\Drivers\IdleAgentWork;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\CleanUp\Contracts\AgentFileStore;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\CleanUp\FinishedAgentReader;
use Domain\Terminals\Support\FinishedChatReader;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

parse_str((string) stream_get_contents(STDIN), $fields);

DB::beginTransaction();
DB::statement('set transaction read only');

$names = $app->make(ActorNameReader::class);
$listed = static fn (string $key): array => array_values(array_filter(explode(',', $fields[$key] ?? '')));
$chats = [];

foreach ($app->make(FinishedChatReader::class)->typesAmong($listed('chats'), $listed('copies')) as $runId => $type) {
    $actorId = DriverRun::query()->findOrFail($runId)->actor_id;
    $chats[] = [
        'run' => $runId,
        'type' => $type->value,
        'agent' => $names->nameOf($actorId),
    ];
}

$store = $app->make(AgentFileStore::class);
$idleAgents = $app->make(IdleAgentWork::class);
$agents = [];

foreach ($app->make(FinishedAgentReader::class)->finishedAmong($store->actorIds()) as $actorId) {
    if ($idleAgents->isIdle($actorId)) {
        $folder = new AgentContainer($actorId)->sharedFolderIn(config()->string('journal.accounts.driver_stdio_root'));
        $size = (int) Process::run(['du', '-sk', $folder])->output();
        $agents[] = [
            'agent' => $names->nameOf($actorId),
            'kilobytes' => $size,
        ];
    }
}

DB::rollBack();

$answer = [
    'chats' => $chats,
    'agents' => $agents,
];

echo json_encode($answer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), "\n";
