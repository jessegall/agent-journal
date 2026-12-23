<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
use Domain\Chat\Contracts\ChatNoticeSource;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Override;

/**
 * Has a chat say that its terminal works with other files than the journal; a subagent takes the new ones by itself.
 */
final readonly class TerminalUpdateNotice implements ChatNoticeSource
{
    public function __construct(private TerminalUpdateLog $terminals) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noticeOf(string $inboxId, string $agentActorId): Option
    {
        return TerminalChat::query()->forAgent($agentActorId)->inInbox($inboxId)->connected()->option()
            ->filter(fn (TerminalChat $chat): bool => $chat->parent_actor_id->isEmpty()
                && $this->terminals->needsUpdate($chat->driver_run_id))
            ->map(static fn (): string => __('terminals.terminal_update.notice'));
    }
}
