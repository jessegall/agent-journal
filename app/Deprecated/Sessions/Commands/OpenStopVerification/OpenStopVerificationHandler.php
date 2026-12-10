<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\OpenStopVerification;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\CertifyStopVerification\CertifyStopVerificationCommand;
use App\Deprecated\Sessions\Dtos\StartPolicy;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use App\Deprecated\Sessions\Models\StopVerification;
use Generator;
use App\Deprecated\Sessions\Commands\OpenStopVerification\OpenStopVerificationCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class OpenStopVerificationHandler implements CommandHandler
{
    private const string NO_CONDITIONS_SUBMISSION = 'no-conditions';

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, CertifyStopVerificationCommand, mixed, void>
     */
    public function handle(OpenStopVerificationCommand $command): Generator
    {
        $stopId = $command->stopId;

        $session = $this->session->byId($command->sessionId)->resolve();

        $session->assertPolicyFrozen();

        if ($session->stopVerificationOf($stopId)->isDefined()) {
            return;
        }

        $policy = $session->frozen_policy->get();
        $attempt = $session->createStopVerification($stopId, $policy);

        if ($this->settleWithoutConditions($policy, $attempt)) {
            yield new CertifyStopVerificationCommand($session->id, $stopId);
        }
    }

    /**
     * A stop with no conditions has nothing to wait on: it passes as it opens, and answers whether it did, so its work
     * is certified.
     */
    private function settleWithoutConditions(StartPolicy $policy, StopVerification $attempt): bool
    {
        $isWaitingOnNothing = $policy->stopConditions->isEmpty() && ! $attempt->isSettled();

        if (! $isWaitingOnNothing) {
            return false;
        }

        $attempt->settle(StopVerificationStatus::Passed, self::NO_CONDITIONS_SUBMISSION, '');

        return true;
    }
}
