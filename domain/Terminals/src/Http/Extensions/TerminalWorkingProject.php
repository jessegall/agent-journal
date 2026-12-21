<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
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
}
