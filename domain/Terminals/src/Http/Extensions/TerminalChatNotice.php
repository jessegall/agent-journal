<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Chat\Contracts\ChatNoticeSource;
use Domain\Chat\Dto\ChatNotice;
use Domain\Core\Agents\InboxSubject;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Override;

/**
 * Has a chat say that its terminal is closed, or works with other files than the journal, with the command that opens it
 * again. A subagent takes the new files by itself.
 */
final readonly class TerminalChatNotice implements ChatNoticeSource
{
    public function __construct(
        private TerminalUpdateLog $terminals,
        private DriverRunStore $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noticeOf(string $inboxId, string $agentActorId): Option
    {
        if (! $this->runs->hasActiveRunIn($agentActorId, InboxSubject::of($inboxId))) {
            return new Some(self::noticeWith(__('terminals.chat_notice.offline'), $inboxId));
        }

        return TerminalChat::query()->forAgent($agentActorId)->inInbox($inboxId)->connected()->option()
            ->filter(fn (TerminalChat $chat): bool => $chat->parent_actor_id->isEmpty()
                && $this->terminals->needsUpdate($chat->driver_run_id))
            ->map(static fn (): ChatNotice => self::noticeWith(__('terminals.chat_notice.older_files'), $inboxId));
    }

    /**
     * The notice with the command that opens the terminal of the chat again.
     */
    private static function noticeWith(string $text, string $inboxId): ChatNotice
    {
        return new ChatNotice($text, __('terminals.chat_notice.command', ['chat' => $inboxId]));
    }
}
