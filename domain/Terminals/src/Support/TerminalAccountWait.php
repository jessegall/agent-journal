<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Chat\Contracts\AgentAccountWait;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Terminals\Enums\AccountChangeWait;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * What the terminal of an agent waits for before it starts again on the account chosen for it.
 */
final readonly class TerminalAccountWait implements AgentAccountWait
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitOf(AgentContract $agent): Option
    {
        return TerminalChat::query()->forAgent($agent->actorId)->changingAccount()->option()
            ->flatMap(static fn (TerminalChat $chat): Option => $chat->account_change_wait)
            ->map(static fn (AccountChangeWait $wait): string => $wait->label());
    }
}
