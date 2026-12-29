<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Projects\Contracts\WorkingProjectSource;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * An agent in a terminal works in the project of its terminal chat, while that is connected.
 */
final readonly class TerminalWorkingProject implements WorkingProjectSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectIdOf(string $actorId): Option
    {
        return TerminalChat::query()->forAgent($actorId)->connected()->option()
            ->map(static fn (TerminalChat $chat): string => $chat->project_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectIdsOf(array $actorIds): array
    {
        return TerminalChat::query()->forAgents($actorIds)->connected()->get()
            ->unique('agent_actor_id')
            ->mapWithKeys(static fn (TerminalChat $chat): array => [$chat->agent_actor_id => $chat->project_id])
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInLinkedFolder(string $actorId): bool
    {
        return TerminalChat::query()->forAgent($actorId)->connected()->inLinkedFolder()->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectIdOfRun(DriverRunContract $run): Option
    {
        return TerminalChat::query()->ofRunInTerminal($run)->option()
            ->map(static fn (TerminalChat $chat): string => $chat->project_id);
    }
}
