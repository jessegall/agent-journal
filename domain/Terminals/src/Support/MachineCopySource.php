<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\CleanUp\Contracts\AgentCopySource;
use App\Engine\Options\Option;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Gives the copies on users' machines of the child agents that work there.
 */
final readonly class MachineCopySource implements AgentCopySource
{
    public function __construct(private MachineCopyLog $log, private CopyReach $reach) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copyOf(string $actorId): Option
    {
        return TerminalChat::query()->forAgent($actorId)->option()
            ->filter(fn (TerminalChat $chat): bool => $chat->copy_branch
                ->filterNot($this->log->isGone(...))
                ->isDefined())
            ->map(fn (TerminalChat $chat): MachineCopy => new MachineCopy($this->log, $this->reach, $chat));
    }
}
