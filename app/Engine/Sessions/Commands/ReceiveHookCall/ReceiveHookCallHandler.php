<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReceiveHookCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Generator;

#[Handles(ReceiveHookCallCommand::class)]
final readonly class ReceiveHookCallHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Gives the call to the states of the run's actor and records it with their response once that is written down.
     *
     * @param  ReceiveHookCallCommand  $command
     * @param  DriverRun  $run
     * @return Generator<int, RecordHookCallCommand, mixed, HookResponse>
     */
    public function handle(ReceiveHookCallCommand $command, DriverRun $run): Generator
    {
        $response = $this->commands->dispatch(new ListenHookCommand($run->actor_id, $command->call));

        yield new RecordHookCallCommand($command->runId, $command->call, $response);

        return $response;
    }
}
