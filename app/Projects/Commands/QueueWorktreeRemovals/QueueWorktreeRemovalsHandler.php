<?php

declare(strict_types=1);

namespace App\Projects\Commands\QueueWorktreeRemovals;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Jobs\RemoveProjectCheckout;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Reads the projects holding worktrees waiting to be removed and queues each worktree's removal.
 */
final readonly class QueueWorktreeRemovalsHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('removingWorktrees'), Scoped(ProjectResolver::HOLDING_REMOVING_WORKTREES)]
        private ProjectResolver $projects,

    ) {}

    /**
     * @return Generator<int, RemoveProjectCheckout, mixed, void>
     */
    public function handle(QueueWorktreeRemovalsCommand $command): Generator
    {
        foreach ($this->projects->resolve() as $project) {
            foreach ($project->removingWorktrees as $tree) {
                yield new RemoveProjectCheckout($tree->project_id, $tree->id, $tree->operation_id);
            }
        }
    }
}
