<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReceiveHookCall;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\HookReceipt;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\HookReceiptLog;
use App\Engine\Sessions\Hours\HookTimer;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\PreparedStates;
use App\Engine\States\StackLock;
use App\Engine\States\ToolCardComparer;
use Generator;
use Illuminate\Support\Str;

#[Handles(ReceiveHookCallCommand::class)]
final readonly class ReceiveHookCallHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private HookReceiptLog $receipts,
        private ActorResolver $actors,
        private StackLock $lock,
        private PreparedStates $prepared,
        private HookTimer $timer,
        private ToolCardComparer $cards,
    ) {}

    /**
     * Decides on the call, one call of the actor at a time, and keeps the response with the order to record the call.
     * The recording runs after the commit, so the actor's other calls wait for the decision alone.
     *
     * @param  ReceiveHookCallCommand  $command
     * @return Generator<int, RecordHookCallCommand, mixed, HookResponse>
     */
    public function handle(ReceiveHookCallCommand $command): Generator
    {
        $this->timer->startWalk();

        // The row of the run stays free: its lock would make the actor's calls wait for each other's recording.
        $run = DriverRun::query()->findOrFail($command->runId);

        $actor = $this->actors->actorOf($run->actor_id);

        // The states are built before the lock, so the actor's other calls do not wait for that. What they decide on is
        // read under it.
        $this->prepared->prepareFor($actor);

        $this->lock->acquire($actor);

        $call = $command->call->fromRun($run->id, canHoldStop: ! $run->isObserved())->withoutTextsBefore($run->created_at);
        $kept = $command->request->flatMap($this->receipts->receiptOf($run->id, ?));
        $receipt = $kept->getOrCall(fn (): HookReceipt => $this->decide($run, $actor, $call, $command->request));

        $this->prepared->clear();

        $this->timer->endWalk($run, $call, $receipt->response);

        yield new RecordHookCallCommand($run->id, $call->withHookId($receipt->hookId), $receipt->response);

        return $receipt->response;
    }

    /**
     * Gives the call to the states of the run's actor, and keeps their response for when the call is sent again.
     *
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  HookCall  $call
     * @param  Option<HookRequest>  $request
     * @return HookReceipt
     */
    private function decide(
        DriverRun $run,
        Actor $actor,
        HookCall $call,
        Option $request = new None(),
    ): HookReceipt {
        $hookId = $call->hookId->getOrCall(static fn (): string => (string) Str::ulid());
        $response = $this->responseOf($actor, $call->withHookId($hookId));
        $receipt = new HookReceipt($hookId, $response);

        foreach ($request as $named) {
            $this->receipts->keep($run->id, $named, $receipt);
        }

        return $receipt;
    }

    /**
     * What the states of the actor answer; at a tool the card that lay ready for it is held beside their answer.
     */
    private function responseOf(Actor $actor, HookCall $call): HookResponse
    {
        $listen = new ListenHookCommand($actor->actorId(), $call);

        if (! $this->cards->isDueFor($call)) {
            return $this->commands->dispatch($listen);
        }

        $card = $this->cards->cardFor($actor, $call);
        $response = $this->commands->dispatch($listen);

        $this->cards->compare($call, $response, $card);

        return $response;
    }
}
