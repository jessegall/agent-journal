<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\CleanUp\CleanUpStatus;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\CleanUp\Reasons\CopyUnread;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use Domain\Terminals\Data\CopyRemovalData;
use Domain\Terminals\Data\CopyStateData;
use Override;

/**
 * The copy of a child agent on a user's machine, on a branch of its own. The next round of that machine's terminals
 * removes it, and looks once more itself before it does.
 */
final readonly class MachineCopy implements AgentCopy
{
    public function __construct(private MachineCopyLog $log, private string $branch) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function blockers(array $lostFiles): array
    {
        return $this->log->stateOf($this->branch)
            ->map(static fn (CopyStateData $state): array => [
                ...LooseFileReason::besides($state->files, $state->fileCount, $lostFiles),
                ...UnmergedCommitReason::of($state->commits, $state->commitCount),
            ])
            ->getOrElse([new CopyUnread()]);
    }

    /**
     * {@inheritDoc}
     *
     * @throws CleanUpRefused when no machine looked at the copy lately
     */
    #[Override]
    public function remove(array $lostFiles): void
    {
        $state = $this->log->stateOf($this->branch)
            ->getOrThrow(CleanUpRefused::because(new CleanUpStatus([new CopyUnread()])));

        $this->log->noteRemoval(CopyRemovalData::asRead($this->branch, $state, $lostFiles));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeByForce(): void
    {
        $this->log->noteRemoval(CopyRemovalData::byForce($this->branch));
    }
}
