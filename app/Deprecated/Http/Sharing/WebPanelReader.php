<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Sharing;

use App\Deprecated\Access\Dtos\InboxMemberAuthority;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Agents\Data\AgentToolCallDetailData;
use App\Agents\Data\AgentToolCallsData;
use App\Deprecated\Http\Pages\AppContext\Contracts\SharedPageDataProvider;
use App\Deprecated\Http\ReadOnce;
use App\Deprecated\Http\Requests\Web\NotificationHistoryRequest;
use App\Deprecated\Http\Responses\ScrolledList;
use App\Deprecated\Notifications\Data\NotificationChangePage;
use App\Deprecated\Notifications\Data\NotificationPage;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\Support\NotificationChangeFeed;
use App\Deprecated\Notifications\Support\NotificationFeed;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use Inertia\ScrollProp;
use App\Deprecated\Http\Sharing\OccurrenceSelection;
use App\Deprecated\Http\Sharing\NotificationPanelRead;
use App\Deprecated\Http\Sharing\NotificationReceiptDataResolver;

/**
 * Optional reads for Web's panels: the bell's history and replay as selected props of every acting viewer, a refused
 * one included, and each agent's tool call log and each opened call under its own key.
 *
 * @deprecated
 */
final readonly class WebPanelReader implements SharedPageDataProvider
{
    public const string TOOL_CALLS = 'agentToolCalls';

    public const string TOOL_CALL = 'agentToolCall';

    public function __construct(
        private CurrentActor $actors,
        private OccurrenceSelection $occurrences,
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
     * Each agent's tool call log and each opened call the visit names, for a viewer under its own authority; an inbox
     * member reads no tool calls.
     *
     * @return array<string, mixed>
     */
    private function toolCallProps(): array
    {
        if ($this->hasMemberAuthority()) {
            return [];
        }

        return [
            ...$this->occurrences->ofRecords(self::TOOL_CALLS, 'toolCallLogs', $this->toolCallsOf(...)),
            ...$this->occurrences->ofPairs(self::TOOL_CALL, 'toolCalls', $this->toolCallOf(...)),
        ];
    }

    private function toolCallsOf(string $agentId): AgentToolCallsData
    {
        return AgentToolCallsData::ofAgent(AgentResolver::one($agentId)->resolve());
    }

    /**
     * What one call sent and got back, read through the log of the agent it names; a call of another agent is none.
     */
    private function toolCallOf(string $agentId, string $callId): AgentToolCallDetailData|null
    {
        $agent = AgentResolver::one($agentId)->resolve();

        if (! $agent->hasAgentToolCall($callId)) {
            return null;
        }

        return AgentToolCallDetailData::from($agent->getAgentToolCall($callId));
    }

    private function hasMemberAuthority(): bool
    {
        return $this->actors->authority() instanceof InboxMemberAuthority;
    }
}
