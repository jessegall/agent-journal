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
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\HookReceipt;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\HookId;
use App\Engine\Sessions\HookReceiptLog;
use App\Engine\Sessions\Hours\HookTimer;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\QuietWalk;
use Generator;

#[Handles(ReceiveHookCallCommand::class)]
final readonly class ReceiveHookCallHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private HookReceiptLog $receipts,
        private ActorResolver $actors,
        private HookTimer $timer,
        private QuietWalk $quiet,
    ) {}

    /**
     * Decides on the call, and keeps the response with the order to record the call, which runs after the commit.
     *
     * @param  ReceiveHookCallCommand  $command
     * @return Generator<int, RecordHookCallCommand, mixed, HookResponse>
     */
    public function handle(ReceiveHookCallCommand $command): Generator
    {
        $this->timer->startWalk();

        $run = DriverRun::query()->findOrFail($command->runId);

        $call = $command->call->fromRun($run->id, canHoldStop: ! $run->isObserved())
            ->withoutTextsBefore($run->created_at);

        $receipt = $this->receiptFor($run, $call, $command->request);

        $this->timer->endWalk($run, $call, $receipt->response);

        yield new RecordHookCallCommand($run->id, $call->withHookId($receipt->hookId), $receipt->response);

        return $receipt->response;
    }

    /**
     * The response to the call with the id of its hook: the one it got when it was sent before, or what the states
     * decide now.
     *
     * @param  DriverRun  $run
     * @param  HookCall  $call
     * @param  Option<HookRequest>  $request
     * @return HookReceipt
     */
    private function receiptFor(DriverRun $run, HookCall $call, Option $request = new None()): HookReceipt
    {
        $actor = $this->actors->actorOf($run->actor_id);

        foreach ($request->flatMap($this->receipts->receiptOf($run->id, ?)) as $kept) {
            return $kept;
        }

        foreach ($this->quietReceiptFor($run, $actor, $call, $request) as $quiet) {
            return $quiet;
        }

        $kept = $request->flatMap($this->receipts->receiptOf($run->id, ?));

        return $kept->getOrCall(fn (): HookReceipt => $this->decide($run, $actor, $call, $request));
    }

    /**
     * The response to a call that changes nothing in the states of the actor but their counts; none for another.
     *
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @param  HookCall  $call
     * @param  Option<HookRequest>  $request
     * @return Option<HookReceipt>
     */
    private function quietReceiptFor(DriverRun $run, Actor $actor, HookCall $call, Option $request): Option
    {
        if (HookType::tryFrom($call->event) === null) {
            return new None();
        }

        $hookId = $call->hookId->getOrCall(HookId::next(...));

        foreach ($this->quiet->resultsOf($actor, [$call->withHookId($hookId)]) as $results) {
            $receipt = new HookReceipt($hookId, $results[0]->response());

            foreach ($request as $named) {
                $this->receipts->keep($run->id, $named, $receipt);
            }

            return new Some($receipt);
        }

        return new None();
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
        $hookId = $call->hookId->getOrCall(HookId::next(...));
        $listen = new ListenHookCommand($actor->actorId(), $call->withHookId($hookId));
        $response = $this->commands->dispatch($listen);
        $receipt = new HookReceipt($hookId, $response);

        foreach ($request as $named) {
            $this->receipts->keep($run->id, $named, $receipt);
        }

        return $receipt;
    }
}
