<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunSessionEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use Domain\Chat\Contracts\ChatNoticeSource;
use Domain\Chat\Data\ChatNoticeChoiceData;
use Domain\Chat\Dto\ChatNotice;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Dto\MachineChatStatus;
use Domain\Terminals\Enums\UpdateFailure;
use Domain\Terminals\Enums\UpdateQuestion;
use Domain\Terminals\Events\MachineRunEvent;
use Domain\Terminals\Events\TerminalWaitEvent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\ContinuationApproval;
use Domain\Terminals\Support\HeadlessContinuation;
use Domain\Terminals\Support\KnownTerminalChats;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Support\TerminalUpdateOffer;
use Illuminate\Support\Str;
use Override;

/**
 * Has a chat say that its terminal is closed, waits to go on with it or asks its user something, or why the terminal
 * could not take the newer files of the journal, and ask its user whether it takes them by itself.
 */
final readonly class TerminalChatNotice implements ChatNoticeSource
{
    public function __construct(
        private TerminalUpdateLog $terminals,
        private TerminalUpdateOffer $offers,
        private DriverRunStore $runs,
        private ContinuationApproval $approval,
        private MachineChatNotice $machines,
        private KnownTerminalChats $chats,
        private HeadlessContinuation $headless,
        private ProjectsApi $projects,
        private MachinePresence $presence,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noticeOf(string $inboxId, string $agentActorId): Option
    {
        $terminalInboxId = $this->terminalInboxOf($agentActorId, $inboxId);

        // A terminal may ask to go on with a chat whose own only went quiet, so this comes before what that one says.
        return $this->chatIn($terminalInboxId, $agentActorId)
            ->flatMap($this->connectionNoticeOf(...))
            ->orElse($this->terminalNoticeOf($agentActorId, $terminalInboxId));
    }

    /**
     * The status of a connected machine or an outstanding request to open the chat.
     *
     * @param  TerminalChat  $chat
     * @return Option<ChatNotice>
     */
    private function connectionNoticeOf(TerminalChat $chat): Option
    {
        return $this->machines->forChat($chat)
            ->map(static fn (MachineChatStatus $status): ChatNotice => new ChatNotice(
                $status->text,
                detail: $status->detail,
                action: $status->stop,
            ))
            ->orElse($this->requestNoticeOf($chat));
    }

    /**
     * That the terminal of the chat is closed, what its driver asks there, or how it takes newer files; none while it has
     * nothing to say.
     *
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @return Option<ChatNotice>
     */
    private function terminalNoticeOf(string $agentActorId, string $inboxId): Option
    {
        $filters = InboxSubject::runsOf($agentActorId, $inboxId);
        $isOpen = $this->runs->exists($filters->open());

        foreach ($this->chatIn($inboxId, $agentActorId) as $chat) {
            if (! $chat->runs_without_terminal) {
                continue;
            }

            if (! $this->waitsForSomeone($chat)) {
                return new None();
            }

            if ($isOpen) {
                return new Some(self::noticeWith($this->offlineTextOf($agentActorId, $inboxId), $inboxId));
            }
        }

        if (! $isOpen) {
            return new Some($this->offlineNoticeOf($agentActorId, $inboxId));
        }

        return $this->chatIn($inboxId, $agentActorId)
            ->filter(static fn (TerminalChat $chat): bool => $chat->is_connected && $chat->has_terminal_window)
            ->flatMap(fn (TerminalChat $chat): Option => $chat->open_question
                ->map(self::openQuestionNoticeOf(...))
                ->orElse($this->filesNoticeOf($chat)));
    }

    /**
     * Whether an agent without a terminal waits for someone: it needs a terminal, its start failed, or its machine is
     * away while work waits.
     */
    private function waitsForSomeone(TerminalChat $chat): bool
    {
        if ($chat->needs_terminal || $chat->start_failure->isDefined()) {
            return true;
        }

        return $chat->start_wanted_since->isDefined()
            && $chat->machine_mark->filter($this->presence->isHere(...))->isEmpty();
    }

    /**
     * What the driver asks its user, who can only answer in the terminal.
     */
    private static function openQuestionNoticeOf(string $question): ChatNotice
    {
        return new ChatNotice(
            __('terminals.chat_notice.question', ['question' => $question]),
            detail: new Some(__('terminals.chat_notice.answer_in_terminal')),
        );
    }

    /**
     * How the terminal takes the newer files of the journal; none when it works with the newest.
     *
     * @param  TerminalChat  $chat
     * @return Option<ChatNotice>
     */
    private function filesNoticeOf(TerminalChat $chat): Option
    {
        return $this->terminals->stateOf($chat->driver_run_id)
            ->filter(static fn (TerminalUpdateData $state): bool => $state->needsUpdate)
            ->flatMap($this->updateNoticeOf($chat, ?));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingAmong(array $members): array
    {
        return $this->chats->inInboxes(array_keys($members))
            ->filter(static fn (TerminalChat $chat): bool => $chat->isWaitingForUser())
            ->pluck('inbox_id')
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadEventsOf(array $inboxIds): array
    {
        $terminals = $this->chats->inInboxes($inboxIds)->pluck('inbox_id')
            ->unique()
            ->map(RecordReference::to(Inbox::class, ?))
            ->values()
            ->all();

        $groups = [TerminalWaitEvent::class, MachineRunEvent::class, DriverRunSessionEvent::class];

        return DataResolver::broadcastNamesAt($groups, $terminals);
    }

    /**
     * The terminal that waits to go on with the chat, by its machine and its code, with Allow and Deny for the owner; once
     * it is allowed, that it comes. None when no terminal requested it.
     *
     * @param  TerminalChat  $chat
     * @return Option<ChatNotice>
     */
    private function requestNoticeOf(TerminalChat $chat): Option
    {
        if ($chat->isTerminalComing()) {
            return new Some(new ChatNotice(__('terminals.chat_notice.coming')));
        }

        return $chat->continue_machine
            ->filter(static fn (): bool => $chat->isWaitingForOwner())
            ->map(fn (string $machine): ChatNotice => new ChatNotice(
                __('terminals.chat_notice.waiting', ['machine' => $machine]),
                action: $this->approval->actionFor($chat),
                detail: $chat->continue_code->map(self::codeLineOf(...)),
                refusal: $this->approval->refusalFor($chat),
            ));
    }

    /**
     * The code the terminal shows, which the user compares.
     */
    private static function codeLineOf(string $code): string
    {
        return __('terminals.continuation.code', ['code' => $code]);
    }

    /**
     * That the terminal is closed, with the command that opens it and the button that goes on without it.
     */
    private function offlineNoticeOf(string $agentActorId, string $inboxId): ChatNotice
    {
        $notice = self::noticeWith($this->offlineTextOf($agentActorId, $inboxId), $inboxId);

        return $this->chatIn($inboxId, $agentActorId)
            ->map(fn (TerminalChat $chat): ChatNotice => new ChatNotice(
                $notice->text,
                $notice->command,
                action: $this->headless->actionFor($chat->asClosedTerminal()),
                isBusy: $chat->is_start_asked,
                blocker: $this->headless->blockerFor($chat->asClosedTerminal()),
                choice: $this->choiceOf($chat),
            ))
            ->getOrElse($notice);
    }

    /**
     * The dialog of a chat whose own terminal is closed; none for one that is connected or never had a terminal.
     *
     * @param  TerminalChat  $chat
     * @return Option<ChatNoticeChoiceData>
     */
    private function choiceOf(TerminalChat $chat): Option
    {
        if (! $chat->isLeftByItsTerminal()) {
            return new None();
        }

        return $this->projects->findById($chat->project_id)
            ->map(static fn (ProjectContract $project): ChatNoticeChoiceData => new ChatNoticeChoiceData(
                __('terminals.chat_notice.choice_title'),
                __('terminals.chat_notice.choice_place', ['project' => $project->name]),
            ));
    }

    /**
     * That the terminal is closed, why its agent could not go on without it, or that work waits for its machine.
     */
    private function offlineTextOf(string $agentActorId, string $inboxId): string
    {
        foreach ($this->chatIn($inboxId, $agentActorId) as $chat) {
            if ($chat->is_start_asked) {
                return __('terminals.chat_notice.starting');
            }

            foreach ($chat->start_failure as $reason) {
                return __('terminals.chat_notice.start_failed', ['reason' => Str::remove(['“', '”'], $reason)]);
            }

            if ($chat->needs_terminal) {
                return __('terminals.chat_notice.needs_terminal');
            }

            if ($chat->start_wanted_since->isDefined() && $chat->waitsForOneOpening()) {
                return __('terminals.chat_notice.open_once');
            }

            if ($chat->start_wanted_since->isDefined()) {
                return $chat->machine_name
                    ->map(static fn (string $name): string => __('terminals.chat_notice.machine_away', [
                        'machine' => $name,
                    ]))
                    ->getOrElse(__('terminals.chat_notice.waits_for_machine'));
            }
        }

        return __('terminals.chat_notice.offline');
    }

    /**
     * What the user can do about a terminal with older files, or why it could not take them; none while it takes them.
     *
     * @param  TerminalChat  $chat
     * @param  TerminalUpdateData  $state
     * @return Option<ChatNotice>
     */
    private function updateNoticeOf(TerminalChat $chat, TerminalUpdateData $state): Option
    {
        // A terminal of before the question can only be opened again.
        if ($state->answer->isEmpty()) {
            return new Some(self::noticeWith(__('terminals.chat_notice.older_files'), $chat->inbox_id));
        }

        if (! $this->offers->isOn()) {
            return new Some(new ChatNotice(__('terminals.chat_notice.updates_off')));
        }

        if (! $state->updatesByItself()) {
            return new Some(self::questionOf($chat, $state));
        }

        return $state->failure
            ->map(static fn (UpdateFailure $failure): string => __('terminals.chat_notice.update_failed', [
                'reason' => $failure->label(),
            ]))
            ->map(static fn (string $text): ChatNotice => new ChatNotice($text));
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

        if ($state->question->is(UpdateQuestion::Shown)) {
            return new ChatNotice(__('terminals.chat_notice.asking'));
        }

        return new ChatNotice(
            __('terminals.chat_notice.newer_files'),
            action: new Some(PageActionData::ofCommand(
                __('terminals.chat_notice.update'),
                AskAboutTerminalUpdatesCommand::class,
                $chat->id,
            )),
            isBusy: ! $state->question->is(UpdateQuestion::NotAsked),
        );
    }

    /**
     * The chat whose terminal the agent works in: this one, or its newest when this one has no terminal, as an agent gets
     * the messages of every chat it is in.
     */
    private function terminalInboxOf(string $agentActorId, string $inboxId): string
    {
        $inboxIds = $this->chats->ofAgent($agentActorId)->pluck('inbox_id');

        if ($inboxIds->contains($inboxId)) {
            return $inboxId;
        }

        return $inboxIds->first(default: $inboxId);
    }

    /**
     * The terminal of the agent in the inbox; none without one.
     *
     * @param  string  $inboxId
     * @param  string  $agentActorId
     * @return Option<TerminalChat>
     */
    private function chatIn(string $inboxId, string $agentActorId): Option
    {
        return Option::fromValue($this->chats->ofAgent($agentActorId)->firstWhere('inbox_id', $inboxId));
    }

    /**
     * The notice with the command that opens the terminal of the chat again.
     */
    private static function noticeWith(string $text, string $inboxId): ChatNotice
    {
        return new ChatNotice($text, new Some(__('terminals.chat_notice.command', ['chat' => $inboxId])));
    }
}
