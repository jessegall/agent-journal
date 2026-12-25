<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Drivers\CleanUp\Contracts\AgentCopySource;
use App\Engine\Options\Option;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * Knows the worktrees in volumes of the agents that work in a container.
 */
final readonly class WorktreeCopySource implements AgentCopySource
{
    public function __construct(private Dispatcher $jobs, private StorageContentsReader $reader) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copyOf(string $actorId): Option
    {
        $checkouts = ProjectCheckout::query()->forActor($actorId)->agentWorktrees()->notEnded()->with('storage')->get();

        return Option::fromValue($checkouts->all())
            ->map(fn (array $found): WorktreeCopy => new WorktreeCopy($this->jobs, $this->reader, $found));
    }
}
