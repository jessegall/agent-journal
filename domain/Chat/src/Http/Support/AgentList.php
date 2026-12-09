<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Access\AccessConfiguration;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Inboxes\Models\InboxMember;
use App\Messages\Contracts\MessageParticipantSource;
use App\Projects\Models\Project;
use App\Resolvers\Agents\AgentResolver;
use App\Support\IdList;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\AgentPageCursorData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Dtos\Support\ChatAgent;
use Domain\Chat\Http\Resolvers\QuestionChatResolver;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Support\AgentChatSummary;
use Domain\Chat\Support\ChatAgentCatalogue;
use Domain\Chat\Support\ViewerChatResolver;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Support\ShownQuestion;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The chat list a page at a time: the agents the viewer may see, newest chat activity first, each with its status,
 * unread messages, last activity and waiting question, read for the page at once.
 */
final readonly class AgentList
{
    /**
     * Where an agent with no project works.
     */
    private const string SCRATCH_FOLDER = 'An empty folder of its own, in its container.';

    /**
     * How many of the newest questions in the viewer's agent chats are looked at for one still waiting.
     */
    public const int QUESTIONS_READ = 100;

    /**
     * How many agents one page of the chat list holds.
     */
    public const int PAGE_SIZE = 20;

    public function __construct(

        private ViewerChatResolver $chats,
        private ChatAgentCatalogue $agents,
        private CurrentActor $actors,
        private MessageParticipantSource $participants,
        private AccessConfiguration $access,
        private Gate $gate,
        private EditorInboxReader $editors,

    ) {}

    /**
     * The first page, with each agent named after it that the page does not hold, such as the chosen one, so the chat
     * shown is listed.
     *
     * @param  string|list<string>  ...$targetAgentIds
     */
    public function firstPageWith(array|string ...$targetAgentIds): AgentPageData
    {
        $flatTargetAgentIds = IdList::flatten($targetAgentIds);

        $pairChats = $this->pairChats();
        $ranked = $this->ranked(array_keys($pairChats));
        $read = $this->pageItems($ranked, $pairChats);
        $missing = $this->missingAgents($read, $flatTargetAgentIds);

        $extra = $this->extra($missing, $pairChats);

        return $this->pageOf($read, $extra);
    }

    /**
     * The page that starts after the cursor, in the same order.
     */
    public function pageAfter(AgentPageCursorData $cursor): AgentPageData
    {
        $pairChats = $this->pairChats();
        $ranked = $this->ranked(array_keys($pairChats));
        $lastActiveAt = $cursor->afterActiveAt;

        if ($lastActiveAt === null) {
            $ranked->whereNull('activity.last_active_at')->where('agents.id', '<', $cursor->afterAgentId);
        } else {
            $ranked->where(fn (Builder $after) => $this->afterCursor($after, $lastActiveAt, $cursor));
        }

        return $this->pageOf($this->pageItems($ranked, $pairChats), []);
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return list<AgentOptionData>
     */
    public function selected(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        if (! IdList::hasAny($flatIds)) {
            return [];
        }

        return $this->optionsOf($this->extra($flatIds, $this->pairChats()));
    }

    /**
     * @param  string|list<string>  ...$ids
     */
    public function folded(array|string ...$ids): AgentPageData
    {
        $flatIds = IdList::flatten($ids);

        $agents = $this->selected($flatIds);
        $active = array_filter($agents, fn (AgentOptionData $agent) => $agent->sessionId !== null && ! $agent->isRetired);

        return AgentPageData::from(['agents' => array_values($active), 'next' => Optional::create()]);
    }

    /**
     * @param  Builder<Agent>  $ranked
     * @param  array<string, string>  $pairChats
     * @return list<RankedAgent>
     */
    private function pageItems(Builder $ranked, array $pairChats): array
    {
        return $this->itemsOf($ranked->limit(self::PAGE_SIZE + 1), $pairChats);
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

        if ($this->hasAnotherAgentPage($read)) {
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
        $scratchFolder = self::SCRATCH_FOLDER;
        $isOwner = $this->access->isOwner($this->actors->actor());
        $restarts = $this->openRestartsOf(array_keys($byAgent));
        $canEditProjects = $this->gate->allows(AccessType::Create->ability(), Project::class);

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
                $record->chatName,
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

    /**
     * @param  array<string, int>  $unread
     */
    private function unreadCount(array $unread, string|null $inboxId = null): int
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
     * @param  string|list<string>  ...$pairIds
     * @return Builder<Agent>
     */
    private function ranked(array|string ...$pairIds): Builder
    {
        $flatPairIds = IdList::flatten($pairIds);

        $members = InboxMember::query()->forInboxes($flatPairIds)->ofActorType(Agent::storedType())->active()
            ->actorInboxIds()
            ->limit(InboxMember::ATTACHED_LIMIT);

        $activity = ChatMessage::query()->forInboxes($flatPairIds)
            ->latestActivityPerInbox()
            ->limit(count($flatPairIds));

        $agents = $this->agents->visibleQuery()->notDeleted();
        $this->editors->excludeEditors($agents);

        return $agents
            ->leftJoinSub($members, 'members', 'members.actor_id', '=', 'agents.id')
            ->leftJoinSub($activity, 'activity', 'activity.inbox_id', '=', 'members.inbox_id')
            ->select(['agents.id', 'members.inbox_id', 'activity.last_active_at'])
            ->orderByDescNullsLast('activity.last_active_at')
            ->orderByDesc('agents.id');
    }

    /**
     * @param  Builder<Agent>  $ranked
     * @param  array<string, string>  $pairChats
     * @return list<RankedAgent>
     */
    private function itemsOf(Builder $ranked, array $pairChats): array
    {
        $rankedAgents = $ranked->get()->map(function (Agent $agent) use ($pairChats): RankedAgent {
            $inboxId = $agent->getRawOriginal('inbox_id');
            $activity = $agent->getRawOriginal('last_active_at');

            $knownInboxId = is_string($inboxId) ? $inboxId : null;
            $lastActivity = is_string($activity) ? $activity : null;
            $chatName = $pairChats[$knownInboxId] ?? null;

            return new RankedAgent($agent->id, $knownInboxId, $lastActivity, $chatName);
        });

        return array_values($rankedAgents->all());
    }

    /**
     * The viewer's chats of two, keyed by inbox ID.
     *
     * @return array<string, string>
     */
    private function pairChats(): array
    {
        return $this->chats->resolve()->filter(self::isPair(...))->pluck('label', 'id')->all();
    }

    /**
     * @param  string|list<string>  ...$inboxIds
     * @return array<string, int>
     */
    private function unreadIn(array|string ...$inboxIds): array
    {
        $flatInboxIds = IdList::flatten($inboxIds);

        $reader = $this->participants->reader($this->actors->actor());

        return $reader->unreadCountsIn($flatInboxIds);
    }

    /**
     * The chats in which a question to the viewer is still open.
     *
     * @param  string|list<string>  ...$inboxIds
     * @return list<string>
     */
    private function waitingIn(array|string ...$inboxIds): array
    {
        $flatInboxIds = IdList::flatten($inboxIds);

        $viewer = $this->actors->actor();

        $questionIds = self::newestQuestionIds($flatInboxIds);

        $questions = QuestionResolver::collection($questionIds)->resolve();
        $shown = $questions->map(static fn (Question $question) => $question->shown);

        $open = $shown->filter(
            fn (ShownQuestion $question) => $question->answer === null
                && $question->targetType === $viewer->type
                && $question->targetId === $viewer->id,
        );

        $waitingInboxIds = $open->map(fn (ShownQuestion $question) => $question->inboxId)->unique();

        return [...$waitingInboxIds->values()];
    }

    /**
     * @param  list<string>  $missing
     * @param  array<string, string>  $pairChats
     * @return list<RankedAgent>
     */
    private function extra(array $missing, array $pairChats): array
    {
        if (! $this->hasMissingAgents($missing)) {
            return [];
        }

        $ranked = $this->ranked(array_keys($pairChats))->whereKey($missing)->limit(count($missing));

        return $this->itemsOf($ranked, $pairChats);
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
     * @param  string|list<string>  ...$targetAgentIds
     * @return list<string>
     */
    private function missingAgents(array $read, array|string ...$targetAgentIds): array
    {
        $flatTargetAgentIds = IdList::flatten($targetAgentIds);

        $shown = array_slice($read, 0, self::PAGE_SIZE);
        $onPage = array_map(fn (RankedAgent $record) => $record->agentId, $shown);
        $missing = array_diff($flatTargetAgentIds, $onPage);
        $unique = array_unique($missing);

        return array_values($unique);
    }

    /**
     * The open restart of each of these agents that has one, by agent id.
     *
     * @param  string|list<string>  ...$ids
     * @return array<string, AgentRestart>
     */
    private function openRestartsOf(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $agents = EloquentCollection::make(AgentResolver::collection($flatIds)->resolve()->all())->load('openRestart');
        $holding = $agents->filter(static fn (Agent $agent) => $agent->openRestart !== null);

        return $holding->mapWithKeys(static fn (Agent $agent) => [$agent->id => $agent->openRestart])->all();
    }

    /**
     * Whether the chat is between two members.
     */
    private static function isPair(Chat $chat): bool
    {
        return $chat->activeMembers->count() === 2;
    }

    /**
     * The ids of the newest questions shown in these chats.
     *
     * @param  string|list<string>  ...$inboxIds
     * @return list<string>
     */
    private static function newestQuestionIds(array|string ...$inboxIds): array
    {
        $flatInboxIds = IdList::flatten($inboxIds);

        $chats = QuestionChatResolver::among($flatInboxIds)->resolve();
        $questions = $chats->flatMap(static fn (Chat $chat) => $chat->chatMessages)->sortByDesc('created_at');

        $questionIds = $questions->take(self::QUESTIONS_READ)->pluck('source_id')->map(strval(...));

        return iterator_to_array($questionIds, false);
    }

    /**
     * @param  array<array-key, mixed>  $missing
     *
     * @phpstan-assert-if-true !array{} $missing
     */
    private function hasMissingAgents(array $missing): bool
    {
        return $missing !== [];
    }

    /**
     * @param  array<array-key, mixed>  $read
     */
    private function hasAnotherAgentPage(array $read): bool
    {
        return count($read) > self::PAGE_SIZE;
    }
}
