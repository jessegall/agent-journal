<?php

declare(strict_types=1);

namespace App\Sessions\Commands\HoldStopCheck;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Hooks\StopCheckHeld;
use App\Models\Sessions\SessionRequest;
use App\Models\Sessions\StopCheck;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Enums\StopCheckStatus;
use Generator;

final readonly class HoldStopCheckHandler implements CommandHandler
{
    private const string PREPARATION_HELD_SUBMISSION = 'preparation-held';

    public function __construct(private SessionPolicyReader $policies) {}

    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(HoldStopCheckCommand $command): Generator
    {
        $attempt = StopCheck::createForPolicy($command->stop(), $this->policies->policyFor($command->sessionId));
        $attempt->settle(StopCheckStatus::Failed, self::PREPARATION_HELD_SUBMISSION, $command->heldReason);

        $owner = SessionRequest::findOwnerStartOf($attempt->session_id);

        if ($owner->isDefined()) {
            yield new AfterCommit(new StopCheckHeld($owner->get()->owner_work, $attempt->reference));
        }
    }
}
