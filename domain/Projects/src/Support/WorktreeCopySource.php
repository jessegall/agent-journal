<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopySource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * Gives the worktrees in volumes of the agents that work in a container.
 */
final readonly class WorktreeCopySource implements AgentCopySource
{
    public function __construct(
        private Dispatcher $jobs,
        private StorageContentsReader $reader,
        private CommandBus $commands,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copyOf(string $actorId): Option
    {
        $checkouts = ProjectCheckout::query()->forActor($actorId)->agentWorktrees()->notEnded()->get()
            ->load('storage')
            ->values()
            ->all();

        if ($checkouts === []) {
            return new None();
        }

        return new Some(new WorktreeCopy($this->jobs, $this->reader, $this->commands, $checkouts));
    }
}
