<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\OwnCopySource;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * The copy a chat on a user's machine has of its own, unless its machine set that copy up before the agent started.
 */
final readonly class TerminalOwnCopy implements OwnCopySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownCopyOf(string $actorId): Option
    {
        foreach (TerminalChat::query()->forAgent($actorId)->option() as $chat) {
            if (! $chat->hasOwnCopy() || MachineAgent::query()->forChat($chat->id)->exists()) {
                return new None();
            }

            return new Some($chat->copyId());
        }

        return new None();
    }
}
