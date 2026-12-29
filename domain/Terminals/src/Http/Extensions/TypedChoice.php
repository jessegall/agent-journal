<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Contracts\GivenChoiceSource;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Terminals\Events\TerminalSettingsEvent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\KnownTerminalChats;
use Override;

/**
 * The choice the journal typed in a terminal, which the driver there reports only at its next turn.
 */
final readonly class TypedChoice implements GivenChoiceSource
{
    public function __construct(private KnownTerminalChats $chats) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasChoice(AgentContract $agent): bool
    {
        return Option::fromValue($this->chats->ofAgent($agent->actorId)->firstWhere('is_connected', true))
            ->filter(static fn (TerminalChat $chat): bool => $chat->runsOnChoiceOf($agent))
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadEventsOf(string $inboxId): array
    {
        if ($this->chats->inInboxes([$inboxId])->isEmpty()) {
            return [];
        }

        $place = RecordReference::to(Inbox::class, $inboxId);

        return [DataResolver::broadcastNameAt(TerminalSettingsEvent::class, $place)];
    }
}
