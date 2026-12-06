<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenStopCheck;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Attributes\Resolver;

final readonly class OpenStopCheckHandler implements CommandHandler
{
    private const string NO_CONDITIONS_SUBMISSION = 'no-conditions';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private StopCheckResolver $check,

        // ----------[ Dependencies ]----------

        private SessionPolicyReader $policies,

    ) {}

    public function handle(OpenStopCheckCommand $command): void
    {
        $policy = $this->policies->policyFor($command->sessionId);
        StopCheck::create($command->stop(), $policy);
        $attempt = $this->check->forStop($command->stop())->one()->resolve();

        // A stop with no conditions has nothing to wait on: it passes as it opens.
        if ($policy->stopConditions->isEmpty() && ! $attempt->isSettled()) {
            $attempt->settle(StopCheckStatus::Passed, self::NO_CONDITIONS_SUBMISSION, '');
            $attempt->certify();
        }
    }
}
