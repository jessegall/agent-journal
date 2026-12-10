<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProjectWorktree;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\RemoveProjectCheckout;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * @deprecated
 */
final readonly class RemoveProjectWorktreeHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectResolver $project,

    ) {}

    /**
     * @return Generator<int, RemoveProjectCheckout, mixed, void>
     *
     * @throws ProjectFolderRefused when a session of the agent still runs
     */
    public function handle(RemoveProjectWorktreeCommand $command): Generator
    {
        $tree = $this->project->byId($command->projectId)->resolve()->getProjectWorktree($command->worktreeId);

        if ($tree->agent->liveSession !== null) {
            throw ProjectFolderRefused::worktreeInUse($tree->id);
        }

        $tree->startRemoving();

        if ($tree->status === ProjectWorktreeStatus::Removing) {
            yield new RemoveProjectCheckout($tree->project_id, $tree->id, $tree->operation_id);
        }
    }
}
