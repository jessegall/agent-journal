<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\CleanUp\CleanUpStatus;
use App\Engine\Drivers\CleanUp\Contracts\AwaitsLook;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\CleanUp\Reasons\CopyUnread;
use App\Engine\Drivers\CleanUp\Reasons\LooseFileReason;
use App\Engine\Drivers\CleanUp\Reasons\UnmergedCommitReason;
use Domain\Terminals\Data\CopyRemovalData;
use Domain\Terminals\Data\CopyStateData;
use Domain\Terminals\Data\CopyWishData;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The copy of a child agent on a user's machine, on a branch of its own. The next round of that machine's terminals
 * removes it, and looks once more itself before it does.
 */
final readonly class MachineCopy implements AwaitsLook
{
    public function __construct(private MachineCopyLog $log, private CopyReach $reach, private TerminalChat $chat) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function blockers(array $lostFiles): array
    {
        return $this->log->stateOf($this->chat->copy_branch->get())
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
        $state = $this->log->stateOf($this->chat->copy_branch->get())
            ->getOrThrow(CleanUpRefused::because(new CleanUpStatus([new CopyUnread()])));

        $this->log->noteRemoval(CopyRemovalData::asRead($this->chat->copy_branch->get(), $state, $lostFiles));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeByForce(): void
    {
        $this->log->noteRemoval(CopyRemovalData::byForce($this->chat->copy_branch->get()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function askToRemove(string $askerActorId, array $lostFiles): void
    {
        $wish = CopyWishData::from([
            'askerActorId' => $askerActorId,
            'lostFiles' => $lostFiles,
            'askedAt' => now()->toIso8601String(),
        ]);

        $this->log->dropState($this->chat->copy_branch->get());

        $this->log->noteWish($this->chat->copy_branch->get(), $wish);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitText(): string
    {
        $key = $this->reach->isConnected($this->chat) ? 'terminals.copies.wished' : 'terminals.copies.wished_away';

        return __($key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitNotice(): string
    {
        $isConnected = $this->reach->isConnected($this->chat);

        $key = $isConnected ? 'terminals.copies.wished_notice' : 'terminals.copies.wished_away_notice';

        return __($key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAskedFor(): bool
    {
        return $this->log->wishOf($this->chat->copy_branch->get())->isDefined();
    }
}
