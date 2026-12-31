<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\EveryById;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\Data\TriggerFormData;
use App\Engine\Triggers\TriggerFormReader;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\AutomationIntegrationData;
use Domain\Automation\Data\AutomationLimitsData;
use Domain\Automation\Data\ChatAutomationActionData;
use Domain\Automation\Data\ChatAutomationChoicesData;
use Domain\Automation\Data\ChatAutomationEventData;
use Domain\Automation\Data\ChatAutomationPlaceData;
use Domain\Automation\Data\ChatAutomationsData;
use Domain\Automation\Data\ChatAutomationSpeakerData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Dto\ActionForm;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Http\Support\ChatAutomationItemFactory;
use Domain\Automation\Http\Support\CheckDisplay;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\CheckRunnerRegistry;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Support\ReachReviewReader;
use Domain\Automation\Support\ServiceRegistry;
use Domain\Automation\Support\ServiceUseBag;
use Domain\Automation\Support\AutomationTriggers;
use Domain\Chat\ChatDomain;
use Domain\Chat\Support\InsertedTextNames;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads automations of a chat as its card and their own page show them, with what the form lets someone choose from.
 */
#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatAutomationReader
{
    public function __construct(
        private ActionRegistry $actions,
        private AutomationTriggers $triggers,
        private TriggerFormReader $forms,
        private CheckRunnerRegistry $runners,
        private ServiceRegistry $services,
        private CheckDisplay $checks,
        private ReachReviewReader $reviews,
        private PlaceAccessRegistry $access,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
        private CurrentActor $current,
        private InsertedTextNames $insertedTexts,
    ) {}

    /**
     * The selected automations of their chat, without what their form lets someone choose from.
     *
     * @param  RecordReference  $place
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return ChatAutomationsData
     */
    public function dataFor(RecordReference $place, Collection $automations): ChatAutomationsData
    {
        $viewer = $this->current->actor();
        $actions = $this->actions->descriptions();
        $events = $this->triggers->labels();
        $destinationIds = $this->destinationIdsOf($automations);
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($place->id), new ActorIds());
        $names = $this->names->namesOf([...$memberIds, ...self::actorsIn($automations, $actions)]);

        $items = new ChatAutomationItemFactory(
            viewerId: $viewer->actorId(),
            names: $names,
            events: $events,
            actions: $actions,
            forms: $this->actions->formsOf(self::actionKeysIn($automations)),
            places: $this->visiblePlacesOf($viewer, $automations, $destinationIds),
            reviews: $this->reviews->reviewsFor($viewer, self::idsOf($automations)),
            checks: $this->checks->displaysOf($viewer, self::idsOf($automations->filter(self::isCheck(...)))),
            destinationIds: $destinationIds,
            insertedTextNames: $this->insertedTexts->all(),
            integrations: $this->standingsFor($place, $automations),
        );

        return ChatAutomationsData::from([
            'items' => $automations->map($items->itemOf(...))->values()->all(),
            'canChange' => $this->access->mayWrite($viewer, $place),
            'place' => $place->toText(),
            'createHref' => ReaderActionAddress::withoutRecord(CreateAutomationDraftCommand::class),
        ]);
    }

    /**
     * What the form lets someone choose from in the chat, for a viewer who may write there.
     */
    public function choicesIn(RecordReference $place): ChatAutomationChoicesData
    {
        $viewer = $this->current->actor();
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($place->id), new ActorIds());

        return ChatAutomationChoicesData::from([
            'actions' => self::actionChoices($this->offeredDescriptions(), $this->actions->forms()),
            'speakers' => ChatAutomationSpeakerData::listOf($memberIds, $this->names->namesOf($memberIds)),
            'events' => $this->eventChoices(),
            'destinations' => $this->placeChoices(InboxFilters::writableBy($viewer)->listed(), $place->id),
            'sources' => $this->placeChoices(InboxFilters::forActor($viewer)->listed(), $place->id),
            'checkTargets' => $this->runners->choices($viewer, $place),
            'integrations' => array_map(
                static fn (ServiceStanding $one): AutomationIntegrationData => AutomationIntegrationData::choice(
                    $one,
                    $viewer->actorId(),
                ),
                $this->services->offeredIn($place),
            ),
            'limits' => AutomationLimitsData::from(),
            'connectHref' => $this->services->connectAddress(),
        ]);
    }

    /**
     * How the integrations of all these automations stand, by the reference each is named with.
     *
     * @param  RecordReference  $place
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return array<string, ServiceStanding>
     */
    private function standingsFor(RecordReference $place, Collection $automations): array
    {
        $uses = [];

        foreach ($automations as $automation) {
            $uses += $automation->integrations;
        }

        return $this->services->standingsOf(new ServiceUseBag($uses), $place);
    }

    /**
     * The keys of the actions the automations do, each once.
     *
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return list<string>
     */
    private static function actionKeysIn(Collection $automations): array
    {
        return $automations
            ->map(static fn (AutomationContract $automation): string => $automation->action->key)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * What each action somebody can choose says of itself, by its key.
     *
     * @return array<string, ActionDescriptionData>
     */
    private function offeredDescriptions(): array
    {
        return array_intersect_key($this->actions->descriptions(), $this->actions->offered());
    }

    /**
     * The actions the form lets someone choose from.
     *
     * @param  array<string, ActionDescriptionData>  $actions
     * @param  array<string, ActionForm>  $forms
     * @return list<ChatAutomationActionData>
     */
    private static function actionChoices(array $actions, array $forms): array
    {
        $choices = [];

        foreach ($actions as $key => $action) {
            $form = $forms[$key] ?? new ActionForm();

            $choices[] = ChatAutomationActionData::from([
                'value' => $key,
                'label' => $action->label,
                'needsText' => $action->needsText,
                'icon' => $action->icon,
                'sendsToChat' => $action->sendsToChat,
                'namesRecipient' => $action->namesRecipient,
                'joints' => $action->joints,
                'fields' => $form->fields,
                'required' => $form->required,
            ]);
        }

        return $choices;
    }

    /**
     * The form of each event of an agent, by its key.
     *
     * @return array<string, TriggerFormData>
     */
    private function formsByKey(): array
    {
        $offered = array_flip($this->triggers->agentKeys());
        $forms = [];

        foreach ($this->forms->all() as $form) {
            if (array_key_exists($form->key, $offered)) {
                $forms[$form->key] = $form;
            }
        }

        return $forms;
    }

    /**
     * The events the form lets someone choose from.
     *
     * @return list<ChatAutomationEventData>
     */
    private function eventChoices(): array
    {
        $icons = $this->triggers->icons();
        $groups = $this->triggers->groups();
        $forms = $this->formsByKey();
        $choices = [];

        foreach ($this->triggers->labels() as $key => $label) {
            $choices[] = ChatAutomationEventData::from([
                'value' => $key,
                'label' => $label,
                'icon' => $icons[$key],
                'group' => $groups[$key],
                'inputs' => Option::fromArraysValue($forms, $key)
                    ->map(static fn (TriggerFormData $form): array => $form->inputs)
                    ->getOrElse([]),
            ]);
        }

        return $choices;
    }

    /**
     * Whether the automation waits for a command to fail.
     */
    private static function isCheck(AutomationContract $automation): bool
    {
        return $automation->trigger->isCheck();
    }

    /**
     * The ids of the automations.
     *
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return list<string>
     */
    private static function idsOf(Collection $automations): array
    {
        return $automations->keys()->values()->all();
    }

    /**
     * Everyone the automations name: who made them, whose words they wait for, and who they do something for. They may
     * have left the chat.
     *
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @param  array<string, ActionDescriptionData>  $actions
     * @return list<string>
     */
    private static function actorsIn(Collection $automations, array $actions): array
    {
        return [
            ...self::speakersIn($automations),
            ...self::actionActors($automations, $actions),
            ...$automations->map(static fn (AutomationContract $one): string => $one->actorId)->values()->all(),
        ];
    }

    /**
     * The ids of those whose words the automations wait for, who may have left the chat.
     *
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return list<string>
     */
    private static function speakersIn(Collection $automations): array
    {
        $ids = [];

        foreach ($automations as $automation) {
            array_push($ids, ...$automation->trigger->said()->flatMap(
                static fn (SaidTriggerData $said): Option => $said->actorId,
            ));
        }

        return $ids;
    }

    /**
     * The saved recipients and assignees to show with the action.
     *
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @param  array<string, ActionDescriptionData>  $actions
     * @return list<string>
     */
    private static function actionActors(Collection $automations, array $actions): array
    {
        $ids = [];

        foreach ($automations as $automation) {
            foreach (Option::fromArraysValue($actions, $automation->action->key) as $description) {
                if ($description->namesRecipient) {
                    $ids[] = $automation->action->recipientId;
                }

                foreach ($description->assigneeField as $field) {
                    array_push($ids, ...Option::fromArraysValue($automation->action->input, $field));
                }
            }
        }

        return $ids;
    }

    /**
     * The viewer's eligible chats besides the home, however many there are.
     *
     * @param  InboxFilters  $filters
     * @param  string  $home
     * @return list<ChatAutomationPlaceData>
     */
    private function placeChoices(InboxFilters $filters, string $home): array
    {
        $chats = $this->inboxes->findMany($filters->except($home), new EveryById());

        return $chats->map(self::placeOf(...))->values()->all();
    }

    /**
     * The label and id of a chat already known to be readable.
     */
    private static function placeOf(InboxContract $inbox): ChatAutomationPlaceData
    {
        return ChatAutomationPlaceData::from([
            'value' => $inbox->id,
            'label' => $inbox->label,
            'place' => RecordReference::to(Inbox::class, $inbox->id)->toText(),
        ]);
    }

    /**
     * The additional chats named by the definitions that the viewer can read.
     *
     * @param  Actor  $viewer
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @param  array<string, string>  $destinationIds  the chat each writes in, by the id of the automation
     * @return array<string, ChatAutomationPlaceData>
     */
    private function visiblePlacesOf(Actor $viewer, Collection $automations, array $destinationIds): array
    {
        $ids = array_values($destinationIds);

        foreach ($automations as $automation) {
            array_push($ids, ...$automation->trigger->sourceInbox());
        }

        if ($ids === []) {
            return [];
        }

        return $this->inboxes->findMany(InboxFilters::visibleTo($viewer)->only($ids))
            ->map(self::placeOf(...))
            ->all();
    }

    /**
     * The id of the other chat each automation writes in, by the id of the automation.
     *
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return array<string, string>
     */
    private function destinationIdsOf(Collection $automations): array
    {
        $ids = [];

        foreach ($automations as $automation) {
            foreach ($this->actions->chatReachedBy($automation->action->key, $automation->action->input) as $chatId) {
                $ids[$automation->id] = $chatId;
            }
        }

        return $ids;
    }
}
