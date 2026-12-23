<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateSubagentProcess;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;

#[Handles(CreateSubagentProcessCommand::class)]
final readonly class CreateSubagentProcessHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * Creates the process of the request while the run works; a request that has one keeps it.
     */
    public function handle(CreateSubagentProcessCommand $command, DriverRun $run): void
    {
        $hasProcess = Process::query()->withToolCall($command->runId, $command->requestId)->exists();

        if ($hasProcess || $run->is_ended) {
            return;
        }

        foreach ($run->shellRequestOfSubagent($command->requestId) as $request) {
            $own = $request->native_subagent_key->flatMap(
                static fn (string $key): Option => DriverRun::query()->openOfNative($key)->option(),
            )->getOrElse($run);

            Process::createOfSubagent($this->actors->actorOf($own->actor_id), $own, $request);
        }
    }
}
