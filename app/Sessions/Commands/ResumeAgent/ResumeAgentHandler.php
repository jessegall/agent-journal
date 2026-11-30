<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ResumeAgent;

use App\Agents\DriverRequestLedger;
use App\Agents\Drivers\Enums\PauseReason;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Contracts\Work\StackTransactionRunner;
use App\Events\Sessions\AgentHoldReleased;
use App\Exceptions\DriverRequestRefused;
use App\Models\Agents\AgentRuntime;
use App\Sessions\StopHolds;
use App\States\AgentStacks;
use App\States\StartPayloads\StopHoldStart;
use App\States\States;
use App\States\StopHoldState;
use App\Values\StackTarget;
use Generator;

/**
 * Releases the hold the user read: a Stop's hold is taken off the session's stack, a call for attention off its
 * runtime; a hold that changed since, or one only the driver ends, is refused.
 */
final readonly class ResumeAgentHandler implements CommandHandler
{
    public function __construct(
        private DriverRequestLedger $requests,
        private StopHolds $stopHolds,
        private AgentStacks $stacks,
        private States $states,
        private StackTransactionRunner $transactions,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(ResumeAgentCommand $command): Generator
    {
        $target = $command->target();
        $runtime = $this->requests->runtimeOf($target);

        if ($command->expectedHold === PauseReason::Interrupted) {
            $this->releaseStop($target, $runtime);
        } else {
            $this->releaseAttention($target, $runtime, $command->expectedHold);
        }

        $actor = $command->dispatchedBy();

        yield new AfterCommit(new AgentHoldReleased($runtime->id, $command->expectedHold, $actor, $command->reason));
    }

    /**
     * @throws DriverRequestRefused
     */
    private function releaseStop(StackTarget $target, AgentRuntime $runtime): void
    {
        if (! $this->stopHolds->holds($target)) {
            throw DriverRequestRefused::holdChanged(
                $target,
                PauseReason::Interrupted->value,
                $runtime->pause_reason->value,
            );
        }

        $this->transactions->run(fn () => $this->stacks->releaseForSession(
            $target,
            $this->states->makeAs(StopHoldState::class, new StopHoldStart($target)),
        ));
    }

    /**
     * @throws DriverRequestRefused
     */
    private function releaseAttention(StackTarget $target, AgentRuntime $runtime, PauseReason $expected): void
    {
        if (! $runtime->isHeldFor($expected)) {
            throw DriverRequestRefused::holdChanged($target, $expected->value, $runtime->pause_reason->value);
        }

        if (! $runtime->canReleaseHold()) {
            throw DriverRequestRefused::holdNotReleasable($target, $runtime->pause_reason->value);
        }

        $runtime->releaseAttention();
    }
}
