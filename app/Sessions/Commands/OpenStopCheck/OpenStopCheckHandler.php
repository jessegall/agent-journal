<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenStopCheck;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(StopCheck::class, new PredicateScope('ofStopInAnySession', new Bind('stop')))]

final readonly class OpenStopCheckHandler implements CommandHandler
{
    private const string NO_CONDITIONS_SUBMISSION = 'no-conditions';

    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  StopCheckResolver<StopCheck>  $check
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentSessionResolver $session,

        private StopCheckResolver $check,

    ) {}

    public function handle(OpenStopCheckCommand $command): void
    {
        $session = $this->session->resolve();

        $session->assertPolicyFrozen();

        $policy = $session->frozen_policy->get();

        StopCheck::create($command->stop(), $policy);

        $attempt = $this->check->resolve();

        // A stop with no conditions has nothing to wait on: it passes as it opens.
        if ($this->needsEmptyStopCheckSettled($policy, $attempt)) {
            $attempt->settle(StopCheckStatus::Passed, self::NO_CONDITIONS_SUBMISSION, '');
            $attempt->certify();
        }
    }

    private function needsEmptyStopCheckSettled(
        \App\Sessions\Dtos\StartPolicy $policy,
        \App\Sessions\Models\StopCheck $attempt,
    ): bool
    {
        return $policy->stopConditions->isEmpty() && ! $attempt->isSettled();
    }
}
