<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Data\AgentToolCallInput;
use App\Agents\Data\AgentToolCallsInput;
use App\Http\Loaders\Agents\AgentToolCallLoader;
use App\Http\Loaders\Agents\AgentToolCallsLoader;
use App\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Http\ReadOnce;
use App\Http\Requests\Web\NotificationHistoryRequest;
use App\Http\Responses\ScrolledList;
use App\Notifications\Data\NotificationChangePage;
use App\Notifications\Data\NotificationPage;
use App\Notifications\Models\NotificationScope;
use App\Notifications\Support\NotificationChangeFeed;
use App\Notifications\Support\NotificationFeed;
use Inertia\ScrollProp;

/**
 * Optional reads for Web's panels: the bell's history and replay as selected props of every acting viewer, a refused
 * one included, and the agent tool call panels of a panel read.
 */
final readonly class WebPanelReader implements SharedPageDataProvider
{
    public function __construct(
        private CurrentActor $actors,
        private PanelReadProvider $reads,
        private AgentToolCallLoader $agentToolCall,
        private AgentToolCallsLoader $agentToolCalls,
        private NotificationPanelRead $notificationReads,
        private NotificationHistoryRequest $history,
        private NotificationFeed $feed,
        private NotificationChangeFeed $changes,
    ) {}

    public function props(): array
    {
        if (! $this->actors->hasActor()) {
            return [];
        }

        return $this->panelProps();
    }

    /**
     * @return array<string, mixed>
     */
    private function panelProps(): array
    {
        return [...$this->notificationProps(), ...$this->toolCallProps()];
    }

    /**
     * The bell's older history pages and its replay after a cursor, each read only when selected.
     *
     * @return array<string, mixed>
     */
    private function notificationProps(): array
    {
        $cursor = new ReadOnce($this->history->notificationPage(...));

        return [
            'notificationReceipts' => $this->notificationReads->selected(
                fn (NotificationScope $scope): NotificationPage => $this->feed->pageOf($scope, $cursor()),
                fn (NotificationPage $page): ScrollProp => $this->receiptScroll($page, $cursor()),
            ),
            'notificationChanges' => $this->notificationReads->selected(
                fn (NotificationScope $scope): NotificationChangePage => $this->changesOf($scope),
                fn (NotificationChangePage $page): NotificationChangePage => $page,
            ),
        ];
    }

    /**
     * A history page as the scroll that adds each older page below it, its receipts matched by id.
     *
     * @return ScrollProp<mixed>
     */
    private function receiptScroll(NotificationPage $page, string|null $cursor = null): ScrollProp
    {
        $reader = NotificationReceiptDataResolver::fromPage($page, $cursor);

        return ScrolledList::selected($reader, 'id');
    }

    private function changesOf(NotificationScope $scope): NotificationChangePage
    {
        $since = $this->history->since();

        return $this->changes->sinceInScope($scope, $since);
    }

    /**
     * @return array<string, mixed>
     */
    private function toolCallProps(): array
    {
        if (! $this->readsToolCalls()) {
            return [];
        }

        return [
            'agentToolCall' => $this->reads->portion(AgentToolCallInput::class, $this->agentToolCall->__invoke(...)),
            'agentToolCalls' => $this->reads->portion(AgentToolCallsInput::class, $this->agentToolCalls->__invoke(...)),
        ];
    }

    /**
     * Whether the request is a panel read of a viewer under its own authority; an inbox member reads no tool calls.
     */
    private function readsToolCalls(): bool
    {
        return $this->reads->hasRequest() && ! $this->hasMemberAuthority();
    }

    private function hasMemberAuthority(): bool
    {
        return $this->actors->authority() instanceof InboxMemberAuthority;
    }
}
