<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RemoveProjectWorktree;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Jobs\RemoveProjectCheckout;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Projects\Commands\RemoveProjectWorktree\RemoveProjectWorktreeCommand;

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
