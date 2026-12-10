<?php

declare(strict_types=1);

namespace App\Processes\Commands\RevokeRunOutcomeAccess;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Notifications\Commands\HideNotificationReceipts\HideNotificationReceiptsCommand;
use App\Processes\Models\ProcessRun;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;
use Generator;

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
