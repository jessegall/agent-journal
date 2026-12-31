<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Support\RecordNumberWriter;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Contracts\AutomationHomePage;
use Domain\Automation\Data\AutomationLimitsData;
use Domain\Automation\Data\AutomationStartPlaceData;
use Domain\Automation\Data\ChatAutomationHomeData;
use Domain\Automation\Data\ChatAutomationReaderData;
use Domain\Automation\Http\Resolvers\ChatAutomationReader;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Collection;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The places and reader for automations that stand in chats.
 */
#[ForRecord(Inbox::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatAutomationPage implements AutomationHomePage
{
    /**
     * The component that draws one automation.
     */
    public const string READER = 'components/chat/AutomationReader';

    /**
     * The most chats offered for a new automation.
     */
    private const int OFFERED_CHAT_LIMIT = 100;

    public function __construct(
        private InboxesApi $inboxes,
        private ChatAutomationReader $reader,
        private CurrentActor $current,
        private ActorNameReader $names,
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private RecordNumberWriter $numbers,
        private UserPermissions $permissions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function visiblePlaces(Actor $viewer, array $ids): array
    {
        return $this->labelsIn(InboxFilters::visibleTo($viewer), $ids);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedPlaces(Actor $viewer, array $ids): array
    {
        if ($this->permissions->coversAll($viewer)) {
            return $this->labelsIn(InboxFilters::all(), $ids);
        }

        return $this->visiblePlaces($viewer, $ids);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startPlaces(Actor $viewer): array
    {
        $filters = InboxFilters::shownTo($viewer)->withMembers()->limit(self::OFFERED_CHAT_LIMIT);
        $chats = $this->inboxes->findMany($filters);
        $ids = $chats->map(static fn (InboxContract $chat): string => $chat->id)->values()->all();
        $writable = $this->inboxes->findMany(InboxFilters::writableBy($viewer)->only($ids))->keyBy('id');
        $marks = $this->marksIn($chats);
        $places = [];

        foreach ($chats as $chat) {
            foreach (array_intersect_key($marks, array_flip($chat->memberActorIds())) as $mark) {
                if ($writable->has($chat->id)) {
                    $places[$chat->id] ??= AutomationStartPlaceData::from([
                        'place' => RecordReference::to(Inbox::class, $chat->id)->toText(),
                        'inboxId' => $chat->id,
                        'label' => $chat->label,
                        'mark' => $mark,
                    ]);
                }
            }
        }

        return array_values($places);
    }

    /**
     * The mark of each agent in the chats, by the id of the agent.
     *
     * @param  Collection<string, covariant InboxContract>  $chats
     * @return array<string, DriverMarkData>
     */
    private function marksIn(Collection $chats): array
    {
        $members = $chats->flatMap(static fn (InboxContract $chat): array => $chat->memberActorIds())->unique();
        $marks = [];

        foreach ($this->agents->findMany(AgentFilters::forActors($members->values()->all())) as $agent) {
            $marks[$agent->actorId] = $this->drivers->markOf($agent->driver);
        }

        return $marks;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, self::READER);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerData(RecordReference $place, AutomationContract $automation): ChatAutomationReaderData
    {
        $data = $this->reader->dataFor($place, new Collection([$automation->id => $automation]));

        return ChatAutomationReaderData::from([
            'automation' => $data->items[0],
            'shownText' => $data->items[0]->text->map($this->numbers->textOf(...)),
            'canChange' => $data->canChange,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function homeData(RecordReference $place, AutomationContract $automation): ChatAutomationHomeData
    {
        $inbox = $this->inboxes->findById($place->id)->getOrThrow(new NotFoundHttpException());
        $names = $this->names->namesOf([$automation->actorId]);
        $maker = $names[$automation->actorId] ?? __('automation.page.unknown_maker');
        $isMine = $this->current->actor()->actorId() === $automation->actorId;
        $chat = route('chats.show', $inbox->id);

        return ChatAutomationHomeData::from([
            'place' => $place->toText(),
            'chat' => $inbox->label,
            'chatMark' => Option::fromArraysValue($this->agentMarksOf([$place]), $place->toText()),
            'readerLabel' => __('automation.page.record', ['number' => $automation->number]),
            'menuLabel' => __('core.page_action.menu_label'),
            'openChat' => PageActionData::visit(__('automation.page.open_chat'), $chat),
            'maker' => $isMine
                ? __('automation.page.made_by_you')
                : __('automation.page.made_by', ['name' => $maker]),
            'limits' => AutomationLimitsData::from(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentMarksOf(array $places): array
    {
        $chatIds = array_map(static fn (RecordReference $place): string => $place->id, $places);
        $found = [];

        foreach (array_chunk($chatIds, QueryLimit::RECORD_LIMIT) as $part) {
            $chats = $this->inboxes->findMany(InboxFilters::all()->only($part)->withMembers());
            $marks = $this->marksIn($chats);

            foreach ($chats as $chat) {
                foreach (array_intersect_key($marks, array_flip($chat->memberActorIds())) as $mark) {
                    $found[RecordReference::to(Inbox::class, $chat->id)->toText()] ??= $mark;
                }
            }
        }

        return $found;
    }

    /**
     * The label of each of the chats the filters keep, keyed by its reference.
     *
     * @param  InboxFilters  $filters
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private function labelsIn(InboxFilters $filters, array $ids): array
    {
        $places = [];

        foreach (array_chunk($ids, QueryLimit::RECORD_LIMIT) as $part) {
            foreach ($this->inboxes->findMany($filters->only($part)) as $inbox) {
                $reference = RecordReference::to(Inbox::class, $inbox->id);

                $places[$reference->toText()] = $inbox->label;
            }
        }

        return $places;
    }
}
