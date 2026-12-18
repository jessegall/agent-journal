<?php

declare(strict_types=1);

namespace Domain\Chat\Docking;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Docking\Contracts\TimedDockable;
use Override;

/**
 * A command running in the background as a card in its chat: a named one shows at once, any other once it has run
 * five seconds, and the cards of one that ended well close five seconds after it ended.
 */
final readonly class DockableProcess implements TimedDockable
{
    /**
     * The seconds a command runs before it shows by itself, and its cards stay after it ended well.
     */
    public const int SECONDS = 5;

    public function __construct(private string $processId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Process::class, $this->processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dockDelaySeconds(): int
    {
        if ($this->process()->filter(self::isNamed(...))->isDefined()) {
            return 0;
        }

        return self::SECONDS;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isReadyToDock(): bool
    {
        return $this->process()->filter(self::isShown(...))->isDefined();
    }

    /**
     * The seconds after the command ended before its cards that are not pinned close; none while they stay.
     *
     * @return Option<int>
     */
    public function closeDelaySeconds(): Option
    {
        if ($this->process()->filter(self::isEndedWell(...))->isDefined()) {
            return new Some(self::SECONDS);
        }

        return None::create();
    }

    /**
     * The command, while it is stored.
     *
     * @return Option<Process>
     */
    private function process(): Option
    {
        return Process::query()->whereKey($this->processId)->option();
    }

    /**
     * Whether the command was started in the background under a name.
     */
    private static function isNamed(Process $process): bool
    {
        return $process->name->isDefined();
    }

    /**
     * Whether the command shows: a named one at once, any other once it still runs or ran five seconds.
     */
    private static function isShown(Process $process): bool
    {
        return $process->name->isDefined() || $process->hasRunFor(self::SECONDS);
    }

    /**
     * Whether the command ended well.
     */
    private static function isEndedWell(Process $process): bool
    {
        return $process->endedWell();
    }
}
