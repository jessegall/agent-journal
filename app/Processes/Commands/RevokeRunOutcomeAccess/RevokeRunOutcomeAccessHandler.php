<?php

declare(strict_types=1);

namespace App\Processes\Commands\RevokeRunOutcomeAccess;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Notifications\Dtos\NotificationTarget;
use App\Processes\Exceptions\RunOutcomeAccessRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

final readonly class RevokeRunOutcomeAccessHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('runId'), Lock]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private NotificationServiceContract $notifications,

    ) {}

    /**
     * @throws RunOutcomeAccessRefused
     */
    public function handle(RevokeRunOutcomeAccessCommand $command): void
    {
        $run = $this->run->resolve();

        if (! $run->isByActor($command->actor())) {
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
