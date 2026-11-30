<?php

declare(strict_types=1);

namespace App\Agents\Commands\InterruptAgent;

use App\Agents\DriverRequestLedger;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Bus\Contracts\CommandHandler;
use App\Contracts\Work\StackTransactionRunner;
use App\States\AgentStacks;
use App\States\StartPayloads\StopHoldStart;
use App\States\States;
use App\States\StopHoldState;
use App\Values\DriverReceipt;
use App\Values\DriverRequestPayload;

/**
 * Stops the agent's turn: the interrupt goes to its runtime, and the hold a Stop puts on the session goes onto its
 * stack at once, so no new turn opens until a person writes to it again or a Resume takes the hold off.
 */
final readonly class InterruptAgentHandler implements CommandHandler
{
    public function __construct(
        private DriverRequestLedger $requests,
        private AgentStacks $stacks,
        private States $states,
        private StackTransactionRunner $transactions,
    ) {}

    public function handle(InterruptAgentCommand $command): DriverReceipt
    {
        $target = $command->target();
        $request = $this->requests->append(
            $target,
            DriverOperation::Interrupt,
            $command->idempotencyKey,
            DriverRequestPayload::nothing(),
        );

        $this->transactions->run(fn () => $this->stacks->pushForSession(
            $target,
            $this->states->makeAs(StopHoldState::class, new StopHoldStart($target)),
        ));

        return $request->receipt;
    }
}
