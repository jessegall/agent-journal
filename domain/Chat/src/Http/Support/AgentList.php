<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Access\Contracts\JournalAdmission;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Http\Projects\ProjectChoices;
use App\Inboxes\Models\InboxMember;
use App\Messages\Contracts\MessageParticipants;
use App\Projects\ConnectionsOwnerAccess;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Support\AgentChatSummary;
use Domain\Chat\Support\ChatAgents;
use Domain\Chat\Support\ChatCatalogue;
use Domain\Questions\Contracts\QuestionSummaryReader;
use Domain\Questions\Support\ShownQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The chat list a page at a time: the agents the viewer may see, newest chat activity first, each with its status,
 * unread messages, last activity and waiting question, read for the page at once.
 */
final readonly class AgentList
{
    /**
     * How many of the newest questions in the viewer's agent chats are looked at for one still waiting.
     */
    public const int QUESTIONS_READ = 100;

    /**
     * How many agents one page of the chat list holds.
     */
    public const int PAGE_SIZE = 20;

    public function __construct(
        private ChatAgents $agents,
        private ChatCatalogue $chats,
        private CurrentActor $actors,
        private MessageParticipants $participants,
        private QuestionSummaryReader $questions,
        private ProjectChoices $projects,
        private JournalAdmission $admission,
        private ConnectionsOwnerAccess $projectAccess,
        #[Resolver]
        private ScriptEditorBindingResolver $scriptEditorBindingResolver,
        #[Resolver]
        private AgentRestartResolver $agentRestartResolver,
        #[Resolver]
        private MessageResolver $messageResolver,
    ) {}

    /**
     * The first page, with each agent named after it that the page does not hold, such as the chosen one, so the chat
     * shown is listed.
     *
     * @param  list<string>  $targetAgentIds
     */
    public function firstPageWith(array $targetAgentIds): AgentPageData
    {
        $pairIds = $this->pairChatIds();
        $read = $this->pageItems($this->ranked($pairIds));
        $missing = $this->missingAgents($read, $targetAgentIds);

        $extra = $this->extra($missing, $pairIds);

        return $this->pageOf($read, $extra);
    }

    /**
     * The page that starts after the cursor, in the same order.
     */
    public function pageAfter(AgentPageCursorData $cursor): AgentPageData
    {
        $ranked = $this->ranked($this->pairChatIds());
        $lastActiveAt = $cursor->afterActiveAt;

        if ($lastActiveAt === null) {
            $ranked->whereNull('activity.last_active_at')->where('agents.id', '<', $cursor->afterAgentId);
        } else {
            $ranked->where(fn (Builder $after) => $this->afterCursor($after, $lastActiveAt, $cursor));
        }

        return $this->pageOf($this->pageItems($ranked), []);
    }

    /**
     * @param  list<string>  $ids
     * @return list<AgentOptionData>
     */
    public function selected(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->optionsOf($this->extra($ids, $this->pairChatIds()));
    }

    public function suggestedName(): string
    {
        $count = $this->agents->visibleQuery()->notDeleted()
            ->whereNotIn('agents.id', $this->scriptEditorBindingResolver->agentIds()->resolve())
            ->count();

        return 'Agent '.($count + 1);
    }

    /**
     * @param  list<string>  $ids
     */
    public function folded(array $ids): AgentPageData
    {
        $agents = $this->selected($ids);
        $active = array_filter($agents, fn (AgentOptionData $agent) => $agent->sessionId !== null && ! $agent->isRetired);

        return AgentPageData::from(['agents' => array_values($active), 'next' => Optional::create()]);
    }

    /**
     * @param  Builder<Agent>  $ranked
     * @return list<RankedAgent>
     */
    private function pageItems(Builder $ranked): array
    {
        return $this->itemsOf($ranked->limit(self::PAGE_SIZE + 1));
    }

    /**
     * The page of the rows read, one past the page telling a next page exists, with the extra rows after it.
     *
     * @param  list<RankedAgent>  $read
     * @param  list<RankedAgent>  $extra
     */
    private function pageOf(array $read, array $extra): AgentPageData
    {
        $shown = array_slice($read, 0, self::PAGE_SIZE);
        $next = Optional::create();

        if (count($read) > self::PAGE_SIZE) {
            $last = $shown[self::PAGE_SIZE - 1];

            $next = AgentPageCursorData::from([
                'afterAgentId' => $last->agentId,
                'afterActiveAt' => $last->lastActiveAt,
            ]);
        }

        return AgentPageData::from(['agents' => $this->optionsOf([...$shown, ...$extra]), 'next' => $next]);
    }

    /**
     * @param  list<RankedAgent>  $records
     * @return list<AgentOptionData>
     */
    private function optionsOf(array $records): array
    {
        $pairs = array_map(fn (RankedAgent $record) => [
            $record->agentId,
            $record,
        ], $records);

        $byAgent = array_column($pairs, 1, 0);

        $agents = $this->agents->visibleAmong(array_keys($byAgent));
        $inboxIds = array_values(array_filter(array_map(fn (RankedAgent $record) => $record->inboxId, $records)));
        $unread = $this->unreadIn($inboxIds);
        $waiting = $this->waitingIn($inboxIds);
        $scratchFolder = $this->projects->scratchFolderDescription();
        $isOwner = $this->admission->isOwner($this->actors->actor());
        $restarts = $this->agentRestartResolver->openOfAgents(array_keys($byAgent))->resolve();
        $canEditProjects = $this->projectAccess->isGranted();

        return array_map(function (ChatAgent $agent) use (
            $byAgent,
            $unread,
            $waiting,
            $scratchFolder,
            $isOwner,
            $restarts,
            $canEditProjects,
        ): AgentOptionData {
            $record = $byAgent[$agent->agentId];

            $unreadCount = $this->unreadCount($unread, $record->inboxId);
            $lastActiveAt = $this->lastActiveAt($record);
            $waitsOnYou = $record->inboxId !== null && in_array($record->inboxId, $waiting, true);

            $activity = new AgentChatSummary(
                $record->inboxId,
                $unreadCount,
                $lastActiveAt,
                $waitsOnYou,
            );

            $settings = $restarts[$agent->agentId]->settings ?? null;
            $pending = [];

            if ($settings !== null) {
                $pending = array_values($settings->all());
            }

            return AgentOptionData::fromAgentOption(
                $agent,
                $activity,
                $scratchFolder,
                $isOwner,
                $canEditProjects,
                $pending,
            );
        }, $agents);
    }

    /** @param array<string, int> $unread */
    private function unreadCount(array $unread, string|null $inboxId): int
    {
        if ($inboxId === null) {
            return 0;
        }

        return Option::fromArraysValue($unread, $inboxId)->getOrElse(0);
    }

    /**
     * The agents the viewer may see, each with its chat with the viewer and when that chat last moved, the most
     * recently moved first, those never moved last, and by id within one time.
     *
     * @param  list<string>  $pairIds
     * @return Builder<Agent>
     */
    private function ranked(array $pairIds): Builder
    {
        $members = InboxMember::query()->ofInboxes($pairIds)->ofActorType(Agent::storedType())->active()
            ->actorInboxIds()
            ->limit(InboxMember::ATTACHED_LIMIT);

        $activity = ChatMessage::query()->ofInboxes($pairIds)
            ->latestActivityPerInbox()
            ->limit(count($pairIds));

        return $this->agents->visibleQuery()
            ->notDeleted()
            ->whereNotIn('agents.id', $this->scriptEditorBindingResolver->agentIds()->resolve())
            ->leftJoinSub($members, 'members', 'members.actor_id', '=', 'agents.id')
            ->leftJoinSub($activity, 'activity', 'activity.inbox_id', '=', 'members.inbox_id')
            ->select(['agents.id', 'members.inbox_id', 'activity.last_active_at'])
            ->orderByRaw('activity.last_active_at desc nulls last')
            ->orderByDesc('agents.id');
    }

    /**
     * @param  Builder<Agent>  $ranked
     * @return list<RankedAgent>
     */
    private function itemsOf(Builder $ranked): array
    {
        $rankedAgents = $ranked->get()->map(function (Agent $agent): RankedAgent {
            $inboxId = $agent->getRawOriginal('inbox_id');
            $activity = $agent->getRawOriginal('last_active_at');

            $knownInboxId = is_string($inboxId) ? $inboxId : null;
            $lastActivity = is_string($activity) ? $activity : null;

            return new RankedAgent(
                $agent->id,
                $knownInboxId,
                $lastActivity,
            );
        });

        return array_values($rankedAgents->all());
    }

    /**
     * The viewer's chats of two, each the chat with one agent.
     *
     * @return list<string>
     */
    private function pairChatIds(): array
    {
        $chatIds = $this->chats->joined()
            ->whereIn('id', InboxMember::query()->inboxIdsWithMemberCount(2))
            ->limit(InboxMember::ATTACHED_LIMIT)
            ->pluck('id')
            ->all();

        return array_values(array_map(strval(...), $chatIds));
    }

    /**
     * @param  list<string>  $inboxIds
     * @return array<string, int>
     */
    private function unreadIn(array $inboxIds): array
    {
        return $this->messageResolver->unreadCountsIn($inboxIds, $this->participants->reader($this->actors->actor()))->resolve();
    }

    /**
     * The chats in which a question to the viewer is still open.
     *
     * @param  list<string>  $inboxIds
     * @return list<string>
     */
    private function waitingIn(array $inboxIds): array
    {
        $viewer = $this->actors->actor();

        $sourceIds = ChatMessage::query()->ofInboxes($inboxIds)
            ->ofType(ChatMessageType::Question)
            ->newestCreatedFirst()
            ->limit(self::QUESTIONS_READ)
            ->pluck('source_id')
            ->all();

        $questionIds = array_values(array_map(strval(...), $sourceIds));

        $open = new Collection($this->questions->shownByIds($questionIds))->filter(
            fn (ShownQuestion $question) => $question->answer === null
                && $question->targetType === $viewer->type
                && $question->targetId === $viewer->id,
        );

        return array_values($open->map(fn (ShownQuestion $question) => $question->inboxId)->unique()->all());
    }

    /**
     * @param  list<string>  $missing
     * @param  list<string>  $pairIds
     * @return list<RankedAgent>
     */
    private function extra(array $missing, array $pairIds): array
    {
        if ($missing === []) {
            return [];
        }

        return $this->itemsOf($this->ranked($pairIds)->whereKey($missing)->limit(count($missing)));
    }

    private function lastActiveAt(RankedAgent $record): CarbonImmutable|null
    {
        if ($record->lastActiveAt === null) {
            return null;
        }

        return CarbonImmutable::parse($record->lastActiveAt);
    }

    /**
     * @param  Builder<Agent>  $after
     * @return Builder<Agent>
     */
    private function afterCursor(Builder $after, string $lastActiveAt, AgentPageCursorData $cursor): Builder
    {
        return $after
            ->where('activity.last_active_at', '<', $lastActiveAt)
            ->orWhere(fn (Builder $tied) => $tied
                ->where('activity.last_active_at', '=', $lastActiveAt)
                ->where('agents.id', '<', $cursor->afterAgentId))
            ->orWhereNull('activity.last_active_at');
    }

    /**
     * @param  list<RankedAgent>  $read
     * @param  list<string>  $targetAgentIds
     * @return list<string>
     */
    private function missingAgents(array $read, array $targetAgentIds): array
    {
        $shown = array_slice($read, 0, self::PAGE_SIZE);
        $onPage = array_map(fn (RankedAgent $record) => $record->agentId, $shown);
        $missing = array_diff($targetAgentIds, $onPage);
        $unique = array_unique($missing);

        return array_values($unique);
    }
}
