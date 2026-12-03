<?php

declare(strict_types=1);

namespace App\Processes\Commands\RevokeRunOutcomeAccess;

use App\Access\Models\User;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Contracts\Notifications;
use App\Notifications\Data\NotificationTarget;
use App\Processes\Exceptions\RunOutcomeAccessRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Support\ActorReference;

final readonly class RevokeRunOutcomeAccessHandler implements CommandHandler
{
    public function __construct(private Notifications $notifications) {}

    /**
     * @throws RunOutcomeAccessRefused
     */
    public function handle(RevokeRunOutcomeAccessCommand $command): void
    {
        $run = ProcessRun::findLockedForAnyActor($command->runId);

        if (! $run->isByActor($command->dispatchedBy())) {
            throw RunOutcomeAccessRefused::ofAnotherActor($run->id);
        }

        if ($run->outcome_user_id === null) {
            return;
        }

        $user = ActorReference::ofClass(User::class, $run->outcome_user_id);
        $run->revokeOutcomeUser();
        $this->notifications->cancel(new NotificationTarget(RunNotificationTargetQuery::KEY, $run->id), $user);
    }
}
