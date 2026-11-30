<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\InterruptStuckTurns;

use App\Agents\DriverRequestLedger;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Bus\Contracts\CommandHandler;
use App\Contracts\Work\StackTransactionRunner;
use App\Engine\EngineAccess;
use App\Models\Drivers\DriverRequest;
use App\States\AgentStacks;
use App\States\StartPayloads\StopHoldStart;
use App\States\States;
use App\States\StopHoldState;
use App\Values\DriverRequestPayload;
use App\Values\StackTarget;
use Carbon\CarbonImmutable;

final readonly class InterruptStuckTurnsHandler implements CommandHandler
{
    /**
     * The longest a turn may run before the journal interrupts it.
     */
    public const int TURN_MINUTES_LIMIT = 240;

    private const int PASS_LIMIT = 20;

    public function __construct(
        private EngineAccess $access,
        private DriverRequestLedger $requests,
        private AgentStacks $stacks,
        private States $states,
        private StackTransactionRunner $transactions,
    ) {}

    /**
     * Each delivery or turn request still applying past the limit gets one interrupt of its runtime, named by the request, and
     * its session is held as a user's Stop holds it, by the hold on its stack.
     */
    public function handle(InterruptStuckTurnsCommand $command): void
    {
        $this->access->assertCleanupGranted(InterruptStuckTurnsCommand::CLEANUP_SCOPE);

        $stuck = DriverRequest::query()
            ->withRuntimeSession()
            ->turnsApplyingSince(CarbonImmutable::now()->subMinutes(self::TURN_MINUTES_LIMIT))
            ->byUpdatedAt()
            ->limit(self::PASS_LIMIT)
            ->get();

        foreach ($stuck as $request) {
            $target = new StackTarget($request->runtime->session->agent_id, $request->runtime->agent_session_id);

            $this->requests->append(
                $target,
                DriverOperation::Interrupt,
                "stuck-turn-{$request->id}",
                DriverRequestPayload::nothing(),
            );

            $this->transactions->run(fn () => $this->stacks->pushForSession(
                $target,
                $this->states->makeAs(StopHoldState::class, new StopHoldStart($target)),
            ));
        }
    }
}
