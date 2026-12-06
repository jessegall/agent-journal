<?php

declare(strict_types=1);

namespace App\Processes\Commands\RevokeRunOutcomeAccess;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Notifications\Dtos\NotificationTarget;
use App\Processes\Exceptions\RunOutcomeAccessRefused;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RevokeRunOutcomeAccessHandler implements CommandHandler
{
    public function __construct(
        private NotificationServiceContract $notifications,
        #[Resolver]
        private ProcessRunResolver $processRunResolver,
    ) {}

    /**
     * @throws RunOutcomeAccessRefused
     */
    public function handle(RevokeRunOutcomeAccessCommand $command): void
    {
        $run = $this->processRunResolver->lockedForAnyActor($command->runId)->resolve();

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
