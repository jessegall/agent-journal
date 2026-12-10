<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenStopVerification;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\CertifyStopVerification\CertifyStopVerificationCommand;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Enums\StopVerificationStatus;
use App\Sessions\Models\StopVerification;
use App\Support\Resolver\Attributes\Bind;
use Generator;

#[Atomic]
final readonly class OpenStopVerificationHandler implements CommandHandler
{
    private const string NO_CONDITIONS_SUBMISSION = 'no-conditions';

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, CertifyStopVerificationCommand, mixed, void>
     */
    public function handle(OpenStopVerificationCommand $command): Generator
    {
        $stopId = $command->stopId;

        $session = $this->session->resolve();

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
