<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * The worktrees of one agent in volumes, one for each project it works in, which a job removes.
 */
final readonly class WorktreeCopy implements AgentCopy
{
    /**
     * @param  Dispatcher  $jobs
     * @param  StorageContentsReader  $reader
     * @param  non-empty-list<ProjectCheckout>  $checkouts
     */
    public function __construct(
        private Dispatcher $jobs,
        private StorageContentsReader $reader,
        private array $checkouts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function blockers(array $lostFiles): array
    {
        $files = [];
        $commits = [];

        foreach ($this->checkouts as $checkout) {
            $state = $this->reader->worktreeStateOf($checkout->storage->asResource());

            $files = [...$files, ...$state->files];
            $commits = [...$commits, ...$state->commits];
        }

        return [
            ...LooseFileReason::besides($files, count($files), $lostFiles),
            ...UnmergedCommitReason::of($commits, count($commits)),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function remove(array $lostFiles): void
    {
        foreach ($this->checkouts as $checkout) {
            $this->jobs->dispatch(RemoveAbandonedWorktree::of($checkout->asResource(), $lostFiles));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeByForce(): void
    {
        foreach ($this->checkouts as $checkout) {
            $this->jobs->dispatch(RemoveAbandonedWorktree::byForce($checkout->asResource()));
        }
    }
}
