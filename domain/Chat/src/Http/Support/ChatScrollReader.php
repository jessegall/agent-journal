<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Actors\Contracts\CurrentActor;
use App\Http\Contracts\LiveValueMarker;
use App\Http\LiveEventList;
use App\Http\Responses\ScrolledList;
use App\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Data\ChatScrollScopeData;
use Domain\Chat\Data\ChatScrollScopesData;
use Domain\Chat\Data\DockPageData;
use Domain\Chat\Data\ScriptEditorChatData;
use Domain\Chat\Data\ScrollReadFailureData;
use Domain\Chat\Data\TerminalLinesPageData;
use Domain\Chat\Data\TerminalScrollScopeData;
use Domain\Chat\Data\TerminalStatusData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatHistoryResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\DockCardsResolver;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Docking\DockPageReader;
use Inertia\Inertia;
use Inertia\OptionalProp;
use Inertia\ScrollProp;

final readonly class ChatScrollReader
{
    public function __construct(

        private CurrentActor $actors,
        private ChatRequest $chat,
        private ChatScrollRequest $request,
        private ScriptEditorChat $editor,
        private ChatOccurrenceTokenCodec $tokens,
        private EmbeddedEditorChat $embeddedEditor,
        private ChatWindowReader $reader,
        private DockPageReader $dock,
        private TerminalScrollReader $terminals,
        private LiveValueMarker $live,

    ) {}

    public function scopes(): ChatScrollScopesData
    {
        $slots = $this->request->slots();

        if ($slots === []) {
            return ChatScrollScopesData::from(['registration' => $this->request->registration(), 'scopes' => []]);
        }

        $subject = $this->subject();
        $scopes = $this->scopesOf($slots, $subject);

        return ChatScrollScopesData::from([
            'registration' => $this->request->registration(),
            'scopes' => $scopes,
            'terminals' => $this->terminalScopes($subject),
        ]);
    }

    /**
     * @param  array<int, array{slot: string, token?: string, binding?: string, record?: string, runId?: string}>  $slots
     * @return list<ChatScrollScopeData>
     */
    private function scopesOf(array $slots, ChatScrollSubject|null $subject = null): array
    {
        $scopes = [];

        foreach ($slots as $position) {
            if (isset($position['runId'])) {
                continue;
            }

            $record = $position['record'] ?? null;
            $admitted = $this->positionSubject($subject, $record);

            if ($admitted === null || $admitted->binding !== ($position['binding'] ?? null)) {
                continue;
            }

            $current = $this->occurrence($admitted, $position['slot'], $record);
            $token = $position['token'] ?? null;
            $previous = $this->previousOccurrence($token);

            if ($token !== null && $previous !== null && $previous->matches($current)) {
                $scopes[] = $previous->descriptor($token);

                continue;
            }

            $scopes[] = $current->descriptor($this->tokens->issue($current));
        }

        return $scopes;
    }

    public function editorPanel(): OptionalProp
    {
        return Inertia::optional($this->embeddedConversation(...));
    }

    private function embeddedConversation(): ScriptEditorChatData|null
    {
        $record = $this->request->editorRecord();

        if ($record === null || $this->subject() === null) {
            return null;
        }

        return $this->embeddedEditor->conversation($record);
    }

    /** @return array<string, mixed> */
    public function properties(): array
    {
        $props = [];

        foreach ($this->request->requestedScrollProps() as $property) {
            if (str_starts_with($property, 'terminalStatus_')) {
                if ($this->request->occurrence() !== '') {
                    $props[$property] = $this->live->on(fn () => $this->read($property), LiveEventList::RUN_OUTPUT);
                }

                continue;
            }

            $props[$property] = Inertia::optional(fn () => $this->read($property));
        }

        return $props;
    }

    /**
     * @return ChatItemsPageData|ScrollReadFailureData|TerminalStatusData
     *                                                                    |ScrollProp<ChatItemsPageData>|ScrollProp<DockPageData>|ScrollProp<TerminalLinesPageData>
     */
    private function read(string $property): ChatItemsPageData|ScrollReadFailureData|TerminalStatusData|ScrollProp
    {
        if (str_starts_with($property, 'terminal')) {
            return $this->terminals->read($property, $this->subject());
        }

        $descriptor = $this->authorizedScope();

        return match ($property) {
            $descriptor?->history => $this->history($descriptor),
            $descriptor?->review => $this->review($descriptor),
            $descriptor?->dock => $this->dockCards($descriptor),
            default => $this->failure(ScrollReadStatus::Refused),
        };
    }

    /** @return ScrollReadFailureData|ScrollProp<ChatItemsPageData> */
    private function history(ChatScrollScopeData $descriptor): ScrollReadFailureData|ScrollProp
    {
        $before = $this->request->cursor($descriptor->before);

        $position = $this->historyPosition($before);

        if ($before !== null && $position === null) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $anchor = $this->request->cursor('chatAnchor');
        $boundary = $position->entryId ?? $anchor;

        if ($boundary !== null
            && ! ChatResolver::one($descriptor->inboxId)->resolve()->hasChatMessage($boundary)) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $requestId = $this->request->requestId();
        $historyAnchor = $position === null ? $anchor : null;

        $history = ChatHistoryResolver::forInbox(
            $descriptor->inboxId,
            $before,
            $position,
            $descriptor->before,
            $descriptor->history,
            $requestId,
            $historyAnchor,
        );

        return new ScrolledList($history, 'id');
    }

    private function review(ChatScrollScopeData $scope): ChatItemsPageData
    {
        $reviewed = $this->reader->reviewEntries(
            $scope->inboxId,
            $this->request->entryIds(),
            $this->request->messageIds(),
        );

        return ChatItemsPageData::from([
            'entries' => $reviewed->entries,
            'hasOlder' => false,
            'status' => ScrollReadStatus::Ready,
            'scope' => $scope->review,
            'requestId' => $this->request->requestId(),
        ]);
    }

    /** @return ScrollReadFailureData|ScrollProp<DockPageData> */
    private function dockCards(ChatScrollScopeData $scope): ScrollReadFailureData|ScrollProp
    {
        $inbox = InboxResolver::one($scope->inboxId)->resolve();
        $token = $this->request->cursor($scope->dockAfter);

        if ($token !== null && ! $this->dock->accepts($inbox, $token)) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $requestId = $this->request->requestId();
        $cards = DockCardsResolver::forInbox($inbox, $scope, $token, $requestId);

        return new ScrolledList($cards, 'entryId');
    }

    private function authorizedScope(): ChatScrollScopeData|null
    {
        $token = $this->request->occurrence();
        $occurrence = $this->tokens->read($token);

        if ($occurrence === null || $occurrence->host !== $this->request->host()) {
            return null;
        }

        $subject = $this->positionSubject($this->subject(), $occurrence->record);

        if ($subject === null) {
            return null;
        }

        if (! $occurrence->matches($this->occurrence($subject, $occurrence->slot, $occurrence->record))) {
            return null;
        }

        return $occurrence->descriptor($token);
    }

    /** @return list<TerminalScrollScopeData> */
    private function terminalScopes(ChatScrollSubject|null $subject = null): array
    {
        if ($subject === null && ($this->chat->selectedInbox()->isDefined() || $this->request->editorKey() !== null)) {
            return [];
        }

        return $this->terminals->scopes($subject);
    }

    private function failure(ScrollReadStatus $status): ScrollReadFailureData
    {
        return ScrollReadFailureData::from(['status' => $status, 'requestId' => $this->request->requestId()]);
    }

    private function subject(): ChatScrollSubject|null
    {
        $profile = $this->request->editorKey();

        if ($profile !== null) {
            return $this->editorSubject($profile);
        }

        $inbox = $this->chat->selectedInbox();

        if ($inbox->isEmpty()) {
            return null;
        }

        $chat = ChatResolver::option($inbox->get())->resolve()->filter($this->isViewersChat(...));

        if ($chat->isDefined()) {
            return new ChatScrollSubject($inbox->get());
        }

        return null;
    }

    private function isViewersChat(Chat $chat): bool
    {
        return $chat->isAttachedTo($this->actors->actor());
    }

    private function editorSubject(string $profile): ChatScrollSubject|null
    {
        $binding = $this->editor->currentBinding($profile);

        if ($binding === null) {
            return null;
        }

        return new ChatScrollSubject($binding->inboxId, $binding->bindingId);
    }

    private function historyPosition(string|null $before = null): ChatHistoryPosition|null
    {
        if ($before === null) {
            return null;
        }

        return ChatHistoryPosition::read($before);
    }

    private function previousOccurrence(string|null $token = null): ChatOccurrence|null
    {
        if ($token === null) {
            return null;
        }

        return $this->tokens->read($token);
    }

    private function positionSubject(ChatScrollSubject|null $host = null, string|null $record = null): ChatScrollSubject|null
    {
        if ($host === null || $record === null) {
            return $host;
        }

        return $this->embeddedEditor->subject($record);
    }

    private function occurrence(ChatScrollSubject $subject, string $slot, string|null $record = null): ChatOccurrence
    {
        return new ChatOccurrence(
            $this->actors->actor()->text(),
            $this->request->host(),
            $slot,
            $subject->inboxId,
            $subject->binding,
            bin2hex(random_bytes(16)),
            $record,
        );
    }
}
