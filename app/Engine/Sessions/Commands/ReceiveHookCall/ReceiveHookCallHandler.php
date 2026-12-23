<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReceiveHookCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\HookReceiptLog;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;

#[Handles(ReceiveHookCallCommand::class)]
final readonly class ReceiveHookCallHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands, private HookReceiptLog $receipts) {}

    /**
     * Gives the call to the states of the run's actor and records it with their response, all or nothing. A call that
     * was answered before gets that answer and does nothing.
     */
    public function handle(ReceiveHookCallCommand $command, DriverRun $run): HookResponse
    {
        $answered = $command->request->flatMap(
            fn (HookRequest $request) => $this->receipts->answerTo($run->id, $request),
        );

        foreach ($answered as $response) {
            return $response;
        }

        $call = $command->call->fromRun($run->id, $run->isObserved());

        $response = $this->commands->dispatch(new ListenHookCommand($run->actor_id, $call));

        $this->commands->dispatch(new RecordHookCallCommand($run->id, $call, $response));

        foreach ($command->request as $request) {
            $this->receipts->keep($run->id, $request, $response);
        }

        return $response;
    }
}
