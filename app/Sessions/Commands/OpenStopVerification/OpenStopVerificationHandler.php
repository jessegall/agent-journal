<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenStopVerification;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Enums\StopVerificationStatus;
use App\Sessions\Models\StopVerification;
use App\Support\Resolver\Attributes\Bind;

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

    public function handle(OpenStopVerificationCommand $command): void
    {
        $stopId = $command->stopId;

        $session = $this->session->resolve();

        $session->assertPolicyFrozen();

        if ($session->stopVerificationOf($stopId)->isDefined()) {
            return;
        }

        $policy = $session->frozen_policy->get();
        $attempt = $session->createStopVerification($stopId, $policy);

        $this->passWithoutConditions($policy, $attempt);
    }

    /**
     * A stop with no conditions has nothing to wait on: it passes and its work is certified as it opens.
     */
    private function passWithoutConditions(StartPolicy $policy, StopVerification $attempt): void
    {
        $isWaitingOnNothing = $policy->stopConditions->isEmpty() && ! $attempt->isSettled();

        if (! $isWaitingOnNothing) {
            return;
        }

        $attempt->settle(StopVerificationStatus::Passed, self::NO_CONDITIONS_SUBMISSION, '');
        $attempt->certify();
    }
}
