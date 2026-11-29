<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReassignAgentRuntime;

use App\Agents\DriverRequestLedger;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\AgentRuntimeReassigned;
use App\Exceptions\DriverRequestRefused;
use App\Models\Agents\AgentSession;
use App\Sessions\SessionTokens;
use Generator;

final readonly class ReassignAgentRuntimeHandler implements CommandHandler
{
    public function __construct(
        private DriverRequestLedger $requests,
        private SessionTokens $credentials,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, int>
     */
    public function handle(ReassignAgentRuntimeCommand $command): Generator
    {
        $target = $command->target();
        $runtime = $this->requests->runtimeOf($target);

        if (! $runtime->isAtGeneration($command->expectedGeneration)) {
            throw DriverRequestRefused::generationChanged(
                $target,
                $command->expectedGeneration,
                $runtime->process_generation,
            );
        }

        if (! $runtime->canBeReassigned()) {
            throw DriverRequestRefused::notReassignable($target);
        }

        $fromHostId = $runtime->host_id;
        $agentSession = AgentSession::query()->findOrFail($target->sessionId);

        $token = $this->credentials->rotate($agentSession);
        $runtime->reassignTo($command->hostId ?? $fromHostId, $token);

        yield new AfterCommit(new AgentRuntimeReassigned(
            $runtime->id,
            $fromHostId,
            $runtime->host_id,
            $runtime->process_generation,
            $command->dispatchedBy(),
            $command->proof,
            $command->reason,
        ));

        return $runtime->process_generation;
    }
}
