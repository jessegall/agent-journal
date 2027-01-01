<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\ShowProcessEnd;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Events\ProcessEndShown;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessEndKey;
use App\Engine\States\Commands\KeepGivenText\KeepGivenTextCommand;
use App\Engine\States\Contracts\ToolCallerReader;
use Generator;

#[Handles(ShowProcessEndCommand::class)]
final readonly class ShowProcessEndHandler extends CommandHandler
{
    public function __construct(private ToolCallerReader $callers) {}

    /**
     * Keeps that the agent of the process knows its end. Nothing for another actor, for a process that goes on, and while
     * a native child works, which calls tools as the agent and does not share its context.
     *
     * @param  ShowProcessEndCommand  $command
     * @return Generator<int, KeepGivenTextCommand|ProcessEndShown>
     */
    public function handle(ShowProcessEndCommand $command): Generator
    {
        $process = Process::query()->forActor($command->actorId)->whereKey($command->processId)->withoutOutput()->option();

        foreach ($process as $found) {
            if ($found->status->isPending() || $this->callers->hasNativeAtWork($command->actorId)) {
                return;
            }

            yield new KeepGivenTextCommand($command->actorId, ProcessEndKey::of($found->id), $found->status->value);

            yield new ProcessEndShown($found->id, $command->actorId);
        }
    }
}
