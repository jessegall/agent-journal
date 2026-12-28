<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Collection;
use Override;

/**
 * The worktrees of one agent in volumes, one for each project it works in, which a job removes.
 */
final readonly class WorktreeCopy implements AgentCopy
{
    /**
     * @param  Dispatcher  $jobs
     * @param  StorageContentsReader  $reader
     * @param  CommandBus  $commands
     * @param  non-empty-list<ProjectCheckout>  $checkouts
     */
    public function __construct(
        private Dispatcher $jobs,
        private StorageContentsReader $reader,
        private CommandBus $commands,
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

        foreach ($this->made() as $checkout) {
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
        $this->endNeverMade();

        foreach ($this->made() as $checkout) {
            $this->jobs->dispatch(RemoveAbandonedWorktree::of($checkout->asResource(), $lostFiles));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeByForce(): void
    {
        $this->endNeverMade();

        foreach ($this->made() as $checkout) {
            $this->jobs->dispatch(RemoveAbandonedWorktree::byForce($checkout->asResource()));
        }
    }

    /**
     * The copies there are; one that failed before it was made holds nothing to lose.
     *
     * @return list<ProjectCheckout>
     */
    private function made(): array
    {
        return new Collection($this->checkouts)
            ->reject(static fn (ProjectCheckout $checkout): bool => $checkout->wasNeverMade())
            ->values()
            ->all();
    }

    /**
     * Ends those that were never made, after which their empty volume counts as unused.
     */
    private function endNeverMade(): void
    {
        foreach ($this->checkouts as $checkout) {
            if ($checkout->wasNeverMade()) {
                $this->commands->dispatchAfterCommit(
                    new EndProjectCheckoutCommand($checkout->project_id, $checkout->id),
                );
            }
        }
    }
}
