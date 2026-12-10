<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RevokeRunOutcomeAccess;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Notifications\Commands\HideNotificationReceipts\HideNotificationReceiptsCommand;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Processes\Commands\RevokeRunOutcomeAccess\RevokeRunOutcomeAccessCommand;

/**
 * @deprecated
 */
#[Atomic]

final readonly class RevokeRunOutcomeAccessHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, HideNotificationReceiptsCommand, mixed, void>
     */
    public function handle(RevokeRunOutcomeAccessCommand $command): Generator
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve();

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
            limit: HideNotificationReceiptsCommand::RECEIPTS_PER_TARGET_LIMIT,
        );
    }
}
