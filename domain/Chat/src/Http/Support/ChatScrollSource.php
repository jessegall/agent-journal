<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Contracts\LiveValueMarker;
use App\Deprecated\Http\LiveEventList;
use App\Deprecated\Http\Responses\ScrolledList;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Data\ChatItemsPageData;
use Domain\Chat\Data\ChatScrollScopeData;
use Domain\Chat\Data\ChatScrollScopesData;
use Domain\Chat\Data\DockPageData;
use Domain\Chat\Data\ScrollReadFailureData;
use Domain\Chat\Data\TerminalLinesPageData;
use Domain\Chat\Data\TerminalScrollScopeData;
use Domain\Chat\Data\TerminalStatusData;
use Domain\Chat\Enums\ScrollReadStatus;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatHistoryDataResolver;
use Domain\Chat\Http\Pages\Chat\Resolvers\DockCardsDataResolver;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\ChatScrollRequest;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Docking\DockPager;
use Inertia\OptionalProp;
use Inertia\ScrollProp;

/**
 * @deprecated
 */
final readonly class ChatScrollSource
{
    public function __construct(

        private CurrentActor $actors,
        private ChatRequest $chat,
        private ChatScrollRequest $request,
        private ScriptEditorChat $editor,
        private ChatOccurrenceTokenCodec $tokens,
        private EmbeddedEditorChat $embeddedEditor,
        private ConversationPager $reader,
        private DockPager $dock,
        private TerminalScrollSource $terminals,
        private LiveValueMarker $live,

    ) {}

    public function scopes(): ChatScrollScopesData
    {
        $slots = $this->request->slots();

        if (! $this->hasSlots($slots)) {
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
            if ($this->hasTerminalPosition($position)) {
                continue;
            }

            $record = $position['record'] ?? null;
            $admitted = $this->positionSubject($subject, $record);

            if ($this->hasUnmatchedBinding($admitted, $position)) {
                continue;
            }

            $current = $this->occurrence($admitted, $position['slot'], $record);
            $token = $position['token'] ?? null;
            $previous = $this->previousOccurrence($token);

            if ($this->hasMatchingPreviousPosition($token, $previous, $current)) {
                $scopes[] = $previous->descriptor($token);

                continue;
            }

            $scopes[] = $current->descriptor($this->tokens->issue($current));
        }

        return $scopes;
    }

    /**
     * @return array<string, mixed>
     */
    public function properties(): array
    {
        $props = [];

        foreach ($this->propertiesOfOccurrence() as $property) {
            if ($this->isTerminalStatusProperty($property)) {
                if ($this->hasOccurrence()) {
                    $props[$property] = $this->live->on(fn () => $this->read($property), LiveEventList::RUN_OUTPUT);
                }

                continue;
            }

            $props[$property] = new OptionalProp(fn () => $this->read($property));
        }

        return $props;
    }

    /**
     * The scroll props the visit's occurrence token names: a chat occurrence's history, review and dock, or a terminal
     * occurrence's output and status; none for a visit with no token. Inertia selects among them by the visit's only.
     *
     * @return list<string>
     */
    private function propertiesOfOccurrence(): array
    {
        $token = $this->request->occurrence();
        $chat = $this->previousOccurrence($token);

        if ($chat === null) {
            return $this->terminals->propertiesOf($token);
        }

        $scope = $chat->descriptor($token);

        return [$scope->history, $scope->review, $scope->dock];
    }

    /**
     * @return ChatItemsPageData|ScrollReadFailureData|TerminalStatusData
     *                                                                    |ScrollProp<ChatItemsPageData>|ScrollProp<DockPageData>|ScrollProp<TerminalLinesPageData>
     */
    private function read(string $property): ChatItemsPageData|ScrollReadFailureData|TerminalStatusData|ScrollProp
    {
        if ($this->isTerminalProperty($property)) {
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

    /**
     * @return ScrollReadFailureData|ScrollProp<ChatItemsPageData>
     */
    private function history(ChatScrollScopeData $descriptor): ScrollReadFailureData|ScrollProp
    {
        $before = $this->request->cursor($descriptor->before);

        $position = $this->historyPosition($before);

        if ($this->hasUnreadableHistoryPosition($before, $position)) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $anchor = $this->request->cursor('chatAnchor');
        $boundary = $position->entryId ?? $anchor;

        if ($this->hasUnknownHistoryBoundary($boundary, $descriptor)) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $requestId = $this->request->requestId();
        $historyAnchor = $position === null ? $anchor : null;

        $history = ChatHistoryDataResolver::forInbox(
            $descriptor->inboxId,
            $before,
            $position,
            $descriptor->before,
            $descriptor->history,
            $requestId,
            $historyAnchor,
        );

        return ScrolledList::selected($history, 'id');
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

    /**
     * @return ScrollReadFailureData|ScrollProp<DockPageData>
     */
    private function dockCards(ChatScrollScopeData $scope): ScrollReadFailureData|ScrollProp
    {
        $inbox = InboxResolver::one($scope->inboxId)->resolve();
        $token = $this->request->cursor($scope->dockAfter);

        if ($this->hasUnacceptedDockToken($token, $inbox)) {
            return $this->failure(ScrollReadStatus::Expired);
        }

        $requestId = $this->request->requestId();
        $cards = DockCardsDataResolver::forInbox($inbox, $scope, $token, $requestId);

        return ScrolledList::selected($cards, 'entryId');
    }

    private function authorizedScope(): ChatScrollScopeData|null
    {
        $token = $this->request->occurrence();
        $occurrence = $this->tokens->read($token);

        if ($this->hasNoHostOccurrence($occurrence)) {
            return null;
        }

        $subject = $this->positionSubject($this->subject(), $occurrence->record);

        if (! $this->isOccurrenceOf($occurrence, $subject)) {
            return null;
        }

        return $occurrence->descriptor($token);
    }

    /**
     * @return list<TerminalScrollScopeData>
     */
    private function terminalScopes(ChatScrollSubject|null $subject = null): array
    {
        if ($this->hasUnresolvedChatSelection($subject)) {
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
        if ($this->hasNoHostedRecord($host, $record)) {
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

    /**
     * @param  array<array-key, mixed>  $slots
     *
     * @phpstan-assert-if-true !array{} $slots
     */
    private function hasSlots(array $slots): bool
    {
        return $slots !== [];
    }

    private function hasOccurrence(): bool
    {
        return $this->request->occurrence() !== '';
    }

    private function isTerminalProperty(string $property): bool
    {
        return str_starts_with($property, 'terminal');
    }

    /**
     * @param  array<array-key, mixed>  $position
     */
    private function hasTerminalPosition(array $position): bool
    {
        return isset($position['runId']);
    }

    /**
     * @param  array<array-key, mixed>  $position
     *
     * @phpstan-assert-if-false !=null $admitted
     */
    private function hasUnmatchedBinding(
        ChatScrollSubject|null $admitted,
        array $position,
    ): bool {
        return $admitted === null || $admitted->binding !== ($position['binding'] ?? null);
    }

    /**
     * @phpstan-assert-if-true !=null $token
     * @phpstan-assert-if-true !=null $previous
     */
    private function hasMatchingPreviousPosition(
        string|null $token,
        ChatOccurrence|null $previous,
        ChatOccurrence $current,
    ): bool {
        return $token !== null && $previous !== null && $previous->matches($current);
    }

    private function isTerminalStatusProperty(string $property): bool
    {
        return str_starts_with($property, 'terminalStatus_');
    }

    /**
     * @phpstan-assert-if-true !=null $before
     * @phpstan-assert-if-true =null $position
     */
    private function hasUnreadableHistoryPosition(
        string|null $before = null,
        ChatHistoryPosition|null $position = null,
    ): bool {
        return $before !== null && $position === null;
    }

    /**
     * @phpstan-assert-if-true !=null $boundary
     */
    private function hasUnknownHistoryBoundary(
        string|null $boundary,
        ChatScrollScopeData $descriptor,
    ): bool {
        return $boundary !== null
            && ! ChatResolver::one($descriptor->inboxId)->resolve()->hasChatMessage($boundary);
    }

    /**
     * @phpstan-assert-if-true !=null $token
     */
    private function hasUnacceptedDockToken(string|null $token, Inbox $inbox): bool
    {
        return $token !== null && ! $this->dock->accepts($inbox, $token);
    }

    /**
     * Whether the occurrence names the slot it claims in the subject: none when the subject could not be placed.
     */
    private function isOccurrenceOf(ChatOccurrence $occurrence, ChatScrollSubject|null $subject = null): bool
    {
        if ($subject === null) {
            return false;
        }

        $expected = $this->occurrence($subject, $occurrence->slot, $occurrence->record);

        return $occurrence->matches($expected);
    }

    /**
     * @phpstan-assert-if-false !=null $occurrence
     */
    private function hasNoHostOccurrence(ChatOccurrence|null $occurrence = null): bool
    {
        return $occurrence === null || $occurrence->host !== $this->request->host();
    }

    /**
     * @phpstan-assert-if-true =null $subject
     */
    private function hasUnresolvedChatSelection(ChatScrollSubject|null $subject = null): bool
    {
        return $subject === null && ($this->chat->selectedInbox()->isDefined() || $this->request->editorKey() !== null);
    }

    /**
     * @phpstan-assert-if-false !=null $host
     * @phpstan-assert-if-false !=null $record
     */
    private function hasNoHostedRecord(
        ChatScrollSubject|null $host = null,
        string|null $record = null,
    ): bool {
        return $host === null || $record === null;
    }
}
