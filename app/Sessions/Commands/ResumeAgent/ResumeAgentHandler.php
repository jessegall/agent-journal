<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ResumeAgent;

use App\Agents\DriverRequestLedger;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\AgentHoldReleased;
use App\Exceptions\DriverRequestRefused;
use Generator;

final readonly class ResumeAgentHandler implements CommandHandler
{
    public function __construct(
        private DriverRequestLedger $requests,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(ResumeAgentCommand $command): Generator
    {
        $target = $command->target();
        $runtime = $this->requests->runtimeOf($target);

        if (! $runtime->isHeldFor($command->expectedHold)) {
            throw DriverRequestRefused::holdChanged(
                $target,
                $command->expectedHold->value,
                $runtime->pause_reason->value,
            );
        }

        if (! $runtime->canReleaseHold()) {
            throw DriverRequestRefused::holdNotReleasable($target, $runtime->pause_reason->value);
        }

        $runtime->releaseHold();
        $actor = $command->dispatchedBy();

        yield new AfterCommit(new AgentHoldReleased($runtime->id, $command->expectedHold, $actor, $command->reason));
    }
}
