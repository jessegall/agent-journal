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
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(StopCheck::class, new PredicateScope('ofStopInAnySession', new Bind('stop')))]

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

        #[Optional]
        private StopCheckResolver $check,

    ) {}

    public function handle(OpenStopCheckCommand $command): void
    {
        $session = $this->session->resolve();

        $session->assertPolicyFrozen();

        $policy = $session->frozen_policy->get();

        $existing = $this->check->resolve();

        if ($existing->isDefined()) {
            return;
        }

        $attempt = StopCheck::create($command->stop(), $policy);

        // A stop with no conditions has nothing to wait on: it passes as it opens.
        if ($this->needsEmptyStopCheckSettled($policy, $attempt)) {
            $attempt->settle(StopCheckStatus::Passed, self::NO_CONDITIONS_SUBMISSION, '');
            $attempt->certify();
        }
    }

    private function needsEmptyStopCheckSettled(
        StartPolicy $policy,
        StopCheck $attempt,
    ): bool {
        return $policy->stopConditions->isEmpty() && ! $attempt->isSettled();
    }
}
