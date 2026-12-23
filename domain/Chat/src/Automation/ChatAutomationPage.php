<?php

declare(strict_types=1);

namespace Domain\Chat\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ForRecord;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Contracts\AutomationPlacePage;
use Domain\Chat\Data\ChatAutomationReaderData;
use Domain\Chat\Http\Resolvers\ChatAutomationReader;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Collection;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The places and reader for automations that stand in chats.
 */
#[ForRecord(Inbox::class)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ChatAutomationPage implements AutomationPlacePage
{
    public function __construct(
        private ChatPolicy $policy,
        private InboxesApi $inboxes,
        private ChatAutomationReader $reader,
        private CurrentActor $current,
        private ActorNameReader $names,
    ) {}

    #[Override]
    public function visiblePlaces(Actor $viewer, array $ids): array
    {
        $places = [];

        foreach ($this->policy->visibleInboxes($viewer, $ids) as $inbox) {
            $reference = RecordReference::to(Inbox::class, $inbox->id);
            $places[$reference->toText()] = $inbox->label;
        }

        return $places;
    }

    #[Override]
    public function readerComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/automation/AutomationReader');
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

        return new ChatAutomationReaderData(
            $data,
            $data->items[0],
            $inbox->label,
            __('automation.page.record'),
            __('core.page_action.menu_label'),
            PageActionData::visit(__('automation.page.open_chat'), $chat),
            $isMine ? __('automation.page.made_by_you') : __('automation.page.made_by', ['name' => $maker]),
        );
    }
}
