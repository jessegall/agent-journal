<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Http\Data\PageActionData;
use Domain\Chat\Contracts\ChatNoticeSource;
use Domain\Chat\Dto\ChatNotice;
use Domain\Core\Agents\InboxSubject;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Override;

/**
 * Has a chat say that its terminal is closed, with the command that opens it again, or how it takes the newer files of the
 * journal: by itself, or once its user asks for that. A subagent takes them by itself.
 */
final readonly class TerminalChatNotice implements ChatNoticeSource
{
    public function __construct(
        private TerminalUpdateLog $terminals,
        private TerminalUpdateOffer $offers,
        private DriverRunStore $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noticeOf(string $inboxId, string $agentActorId): Option
    {
        $terminalInboxId = self::terminalInboxOf($agentActorId, $inboxId);

        $filters = DriverRunFilters::byActors($agentActorId)->forSubjects(InboxSubject::of($terminalInboxId));

        if (! $this->runs->exists($filters->unended())) {
            return new Some(self::noticeWith($this->offlineTextOf($agentActorId, $terminalInboxId), $terminalInboxId));
        }

        return TerminalChat::query()->forAgent($agentActorId)->inInbox($terminalInboxId)->connected()->option()
            ->filter(static fn (TerminalChat $chat): bool => $chat->parent_actor_id->isEmpty())
            ->flatMap(fn (TerminalChat $chat): Option => $this->terminals->stateOf($chat->driver_run_id)
                ->filter(static fn (TerminalUpdateData $state): bool => $state->isBehind())
                ->map(fn (TerminalUpdateData $state): ChatNotice => $this->updateNoticeOf($chat, $state)));
    }

    /**
     * That the terminal is closed, or why it did not come back when it started again.
     */
    private function offlineTextOf(string $agentActorId, string $inboxId): string
    {
        return TerminalChat::query()->forAgent($agentActorId)->inInbox($inboxId)->option()
            ->flatMap(fn (TerminalChat $chat): Option => $this->terminals->failedRestartOf($chat->driver_run_id))
            ->map(static fn (UpdateFailure $failure): string => __('terminals.chat_notice.restart_failed', [
                'reason' => $failure->label(),
            ]))
            ->getOrElse(__('terminals.chat_notice.offline'));
    }

    /**
     * What a terminal that works with older files does about it, or what its user can do.
     */
    private function updateNoticeOf(TerminalChat $chat, TerminalUpdateData $state): ChatNotice
    {
        // A terminal of before the question can only be opened again.
        if ($state->answer->isEmpty()) {
            return self::noticeWith(__('terminals.chat_notice.older_files'), $chat->inbox_id);
        }

        if (! $this->offers->isOn()) {
            return new ChatNotice(__('terminals.chat_notice.updates_off'));
        }

        if (! $state->updatesByItself()) {
            return self::questionOf($chat, $state);
        }

        $progress = $state->needsUpdate
            ? __('terminals.chat_notice.updating')
            : __('terminals.chat_notice.restarting');

        $text = $state->failure
            ->map(static fn (UpdateFailure $failure): string => __('terminals.chat_notice.update_failed', [
                'reason' => $failure->label(),
            ]))
            ->getOrElse($progress);

        return new ChatNotice($text);
    }

    /**
     * The button that puts the question to the user in the terminal, or the command where the terminal cannot show it.
     */
    private static function questionOf(TerminalChat $chat, TerminalUpdateData $state): ChatNotice
    {
        if (! $state->canAsk) {
            return new ChatNotice(
                __('terminals.chat_notice.ask_with_command'),
                new Some(__('terminals.chat_notice.updates_command')),
            );
        }

        if ($state->isAsked) {
            return new ChatNotice(__('terminals.chat_notice.asking'));
        }

        return new ChatNotice(__('terminals.chat_notice.newer_files'), action: new Some(PageActionData::ofCommand(
            __('terminals.chat_notice.update_by_itself'),
            AskAboutTerminalUpdatesCommand::class,
            $chat->id,
        )));
    }

    /**
     * The chat whose terminal the agent works in: this one, or its newest when this one has no terminal, as an agent gets
     * the messages of every chat it is in.
     */
    private static function terminalInboxOf(string $agentActorId, string $inboxId): string
    {
        $inboxIds = TerminalChat::query()->forAgent($agentActorId)->latest('id')->pluck('inbox_id');

        if ($inboxIds->contains($inboxId)) {
            return $inboxId;
        }

        return $inboxIds->first(default: $inboxId);
    }

    /**
     * The notice with the command that opens the terminal of the chat again.
     */
    private static function noticeWith(string $text, string $inboxId): ChatNotice
    {
        return new ChatNotice($text, new Some(__('terminals.chat_notice.command', ['chat' => $inboxId])));
    }
}
