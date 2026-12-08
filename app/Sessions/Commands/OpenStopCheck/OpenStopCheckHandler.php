<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenStopCheck;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

final readonly class OpenStopCheckHandler implements CommandHandler
{
    private const string NO_CONDITIONS_SUBMISSION = 'no-conditions';

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  StopCheckResolver<Option<StopCheck>>  $check
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentSessionResolver $session,

        #[Optional, Scoped(StopCheckResolver::OF_STOP_IN_ANY_SESSION)]
        private StopCheckResolver $check,

    ) {}

    public function handle(OpenStopCheckCommand $command): void
    {
        $session = $this->session->resolve();

        $session->assertPolicyFrozen();

        if ($this->check->exists()) {
            return;
        }

        $policy = $session->frozen_policy->get();
        $attempt = StopCheck::create($session, $command->stopId, $policy);

        $this->passWithoutConditions($policy, $attempt);
    }

    /**
     * A stop with no conditions has nothing to wait on: it passes and its work is certified as it opens.
     */
    private function passWithoutConditions(StartPolicy $policy, StopCheck $attempt): void
    {
        $hasConditions = ! $policy->stopConditions->isEmpty();

        if ($hasConditions || $attempt->isSettled()) {
            return;
        }

        $attempt->settle(StopCheckStatus::Passed, self::NO_CONDITIONS_SUBMISSION, '');
        $attempt->certify();
    }
}
