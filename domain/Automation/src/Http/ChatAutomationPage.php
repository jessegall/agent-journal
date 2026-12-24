<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Contracts\AutomationHomePage;
use Domain\Automation\Data\ChatAutomationReaderData;
use Domain\Automation\Http\Resolvers\ChatAutomationReader;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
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
    public function __construct(
        private InboxesApi $inboxes,
        private ChatAutomationReader $reader,
        private CurrentActor $current,
        private ActorNameReader $names,
        private AgentsApi $agents,
        private DriverRegistry $drivers,
    ) {}

    #[Override]
    public function visiblePlaces(Actor $viewer, array $ids): array
    {
        $places = [];

        foreach ($this->inboxes->findMany(InboxFilters::visibleTo($viewer)->only($ids)) as $inbox) {
            $reference = RecordReference::to(Inbox::class, $inbox->id);

            $places[$reference->toText()] = $inbox->label;
        }

        return $places;
    }

    #[Override]
    public function readerComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/chat/AutomationReader');
    }

    #[Override]
    public function readerData(RecordReference $place, AutomationContract $automation): ChatAutomationReaderData
    {
        $inbox = $this->inboxes->findById($place->id)->getOrThrow(new NotFoundHttpException());
        $data = $this->reader->dataFor($place, new Collection([$automation->id => $automation]));
        $names = $this->names->namesOf([$automation->actorId]);
        $maker = $names[$automation->actorId] ?? __('automation.page.unknown_maker');
        $isMine = $this->current->actor()->actorId() === $automation->actorId;
        $chat = route('chats.show', $inbox->id);

        return ChatAutomationReaderData::from([
            'automations' => $data,
            'automation' => $data->items[0],
            'chat' => $inbox->label,
            'chatMark' => $this->markOf($inbox->id),
            'readerLabel' => __('automation.page.record', ['number' => $automation->number]),
            'menuLabel' => __('core.page_action.menu_label'),
            'openChat' => PageActionData::visit(__('automation.page.open_chat'), $chat),
            'maker' => $isMine
                ? __('automation.page.made_by_you')
                : __('automation.page.made_by', ['name' => $maker]),
        ]);
    }

    /**
     * The mark of the first agent in the chat; none for a chat without one.
     *
     * @param  string  $inboxId
     * @return Option<DriverMarkData>
     */
    private function markOf(string $inboxId): Option
    {
        $members = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());

        return $this->agents->findFirst(AgentFilters::forActors($members))
            ->map(fn (AgentContract $agent): DriverMarkData => $this->drivers->markOf($agent->driver));
    }
}
