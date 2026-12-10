<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\QueueWorktreeRemovals;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Jobs\RemoveProjectCheckout;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Projects\Commands\QueueWorktreeRemovals\QueueWorktreeRemovalsCommand;

/**
 * Reads the projects holding worktrees waiting to be removed and queues each worktree's removal.
 *
 * @deprecated
 */
final readonly class QueueWorktreeRemovalsHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('removingWorktrees')]
        private ProjectResolver $projects,

    ) {}

    /**
     * @return Generator<int, RemoveProjectCheckout, mixed, void>
     */
    public function handle(QueueWorktreeRemovalsCommand $command): Generator
    {
        foreach ($this->projects->holdingRemovingWorktrees()->resolve() as $project) {
            foreach ($project->removingWorktrees as $tree) {
                yield new RemoveProjectCheckout($tree->project_id, $tree->id, $tree->operation_id);
            }
        }
    }
}
