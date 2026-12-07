<?php

declare(strict_types=1);

namespace App\Processes\Commands\RevokeRunOutcomeAccess;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Commands\HideNotificationReceipts\HideNotificationReceiptsCommand;
use App\Notifications\NotificationService;
use App\Processes\Models\ProcessRun;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class RevokeRunOutcomeAccessHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, HideNotificationReceiptsCommand, mixed, void>
     */
    public function handle(RevokeRunOutcomeAccessCommand $command): Generator
    {
        $run = $this->run->resolve();

        $outcome_user_id = $run->outcome_user_id;

        if ($outcome_user_id === null) {
            return;
        }

        $user = ActorReference::ofClass(User::class, $outcome_user_id);

        $run->revokeOutcomeUser();

        yield new HideNotificationReceiptsCommand(
            recipient: $user,
            targetType: RunNotificationTargetQuery::KEY,
            targetIds: [$run->id],
            limit: NotificationService::RECEIPTS_PER_TARGET_LIMIT,
        );
    }
}
