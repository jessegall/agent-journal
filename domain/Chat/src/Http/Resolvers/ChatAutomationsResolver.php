<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use App\Http\Enums\CreationFieldType;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Contracts\AutomationsApi;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Chat\Contracts\AutomationDraftChoices;
use Domain\Chat\Data\ChatAutomationActionData;
use Domain\Chat\Data\ChatAutomationChoicesData;
use Domain\Chat\Data\ChatAutomationData;
use Domain\Chat\Data\ChatAutomationEventData;
use Domain\Chat\Data\ChatAutomationsData;
use Domain\Chat\Data\ChatAutomationSpeakerData;
use Domain\Chat\Data\ChatAutomationTriggerData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the automations that stand in the chat, for its card and for the button that opens it.
 *
 * @implements PageResolver<ChatAutomationsData>
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ChatAutomationsResolver implements AutomationDraftChoices, PageResolver
{
    /**
     * How many automations the card shows at most.
     */
    private const int SHOWN_AUTOMATIONS = 100;

    public function __construct(
        private ChatRequest $request,
        private AutomationsApi $automations,
        private ChatPolicy $policy,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatAutomationsData
    {
        $place = $this->request->place();
        $automations = $this->automationsOfChat();
        $actions = $this->automations->actions();
        $fields = $this->automations->actionFields();
        $events = $this->automations->eventTriggers();
        $memberIds = $this->inboxes->memberActorIds($place->id);
        $names = $this->names->namesOf([...$memberIds, ...self::speakersIn($automations)]);
        $items = [];
        $eventChoices = [];

        foreach ($events as $key => $label) {
            $eventChoices[] = new ChatAutomationEventData($key, $label);
        }

        foreach ($automations as $automation) {
            $action = Option::fromArraysValue($actions, $automation->action->key);

            $details = self::detailsOf($automation, $fields[$automation->action->key]['fields'] ?? []);
            $items[] = self::itemOf($automation, $names, $events, $details, $action);
        }

        return new ChatAutomationsData(
            $items,
            self::choicesOf($actions, $fields),
            self::speakersOf($memberIds, $names),
            $this->policy->write($place->id),
            $place->toText(),
            ReaderActionAddress::withoutRecord(CreateAutomationCommand::class),
            $eventChoices,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function draftChoices(): Option
    {
        $inboxId = $this->request->recordId();

        if (! $this->policy->write($inboxId)) {
            return new None();
        }

        $actions = array_keys($this->automations->actions());
        $memberIds = $this->inboxes->memberActorIds($inboxId);
        $names = $this->names->namesOf($memberIds);
        $speakers = self::speakersOf($memberIds, $names);

        return new Some(new ChatAutomationChoicesData($actions, $speakers));
    }

    /**
     * How many automations are not done, and whether one waits for the viewer. Who may only read a chat without any has
     * no button.
     */
    public function badge(): ChildCardBadgeData
    {
        $canChange = $this->policy->write($this->request->place()->id);
        $automations = $this->automationsOfChat();
        $isLeft = static fn (AutomationContract $one): bool => $one->status->isNot(AutomationStatus::Done);
        $needsSomeone = static fn (AutomationContract $one): bool => $one->status->is(AutomationStatus::NeedsYou);

        return new ChildCardBadgeData(
            $automations->filter($isLeft)->count(),
            $canChange && $automations->contains($needsSomeone),
            ! $canChange && $automations->isEmpty(),
        );
    }

    /**
     * The automations that stand in the chat, the newest first.
     *
     * @return Collection<string, covariant AutomationContract>
     */
    private function automationsOfChat(): Collection
    {
        $filters = AutomationFilters::all()->in($this->request->place());

        return $this->automations->findMany($filters->limit(self::SHOWN_AUTOMATIONS));
    }

    /**
     * What the form lets someone choose from.
     *
     * @param  array<string, ActionDescriptionData>  $actions
     * @param  array<string, array{fields: list<CreationFieldData>, required: list<string>}>  $fields
     * @return list<ChatAutomationActionData>
     */
    private static function choicesOf(array $actions, array $fields): array
    {
        $choices = [];

        foreach ($actions as $key => $action) {
            $choices[] = new ChatAutomationActionData(
                $key,
                $action->label,
                $action->needsText,
                $fields[$key]['fields'] ?? [],
                $fields[$key]['required'] ?? [],
            );
        }

        return $choices;
    }

    /**
     * What the saved action will do, in the labels the form uses.
     *
     * @param  AutomationContract  $automation
     * @param  list<CreationFieldData>  $fields
     * @return array<string, string>
     */
    private static function detailsOf(AutomationContract $automation, array $fields): array
    {
        $details = [];

        foreach ($fields as $field) {
            $value = $automation->action->input[$field->name] ?? '';

            if ($value !== '') {
                $details[$field->label] = self::displayedValue($field, $value);
            }
        }

        return $details;
    }

    /** The text of a field or the label of its saved choice. */
    private static function displayedValue(CreationFieldData $field, string $value): string
    {
        if ($field->type !== CreationFieldType::Choice) {
            return $value;
        }

        $option = array_find($field->options, static fn (CreationOptionData $one): bool => $one->value === $value);

        return $option->label ?? __('chat.automations.choice_gone');
    }

    /**
     * The members of the chat, each as a choice.
     *
     * @param  list<string>  $memberIds
     * @param  array<string, string>  $names
     * @return list<ChatAutomationSpeakerData>
     */
    private static function speakersOf(array $memberIds, array $names): array
    {
        return array_map(
            static fn (string $id): ChatAutomationSpeakerData => new ChatAutomationSpeakerData($id, $names[$id] ?? $id),
            $memberIds,
        );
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
     * What the automation waits for.
     *
     * @param  AutomationContract  $automation
     * @param  array<string, string>  $names
     * @param  array<string, string>  $events
     * @return ChatAutomationTriggerData
     */
    private static function triggerOf(
        AutomationContract $automation,
        array $names,
        array $events,
    ): ChatAutomationTriggerData {
        foreach ($automation->trigger->event() as $event) {
            $label = $events[$event->key] ?? __('chat.automations.trigger_gone');

            return ChatAutomationTriggerData::ofEvent($event, $label);
        }

        return $automation->trigger->said()
            ->map(ChatAutomationTriggerData::ofWords(?, $names))
            ->getOrCall(static fn () => ChatAutomationTriggerData::ofTime($automation->trigger->time()->get()));
    }

    /**
     * The automation as a row.
     *
     * @param  AutomationContract  $automation
     * @param  array<string, string>  $names  the name of each actor by its id
     * @param  array<string, string>  $events  event labels by key
     * @param  array<string, string>  $details  saved values by their field labels
     * @param  Option<ActionDescriptionData>  $action  none while its domain is off
     * @return ChatAutomationData
     */
    private static function itemOf(
        AutomationContract $automation,
        array $names,
        array $events,
        array $details,
        Option $action = new None(),
    ): ChatAutomationData {
        $isOn = $automation->status->is(AutomationStatus::On);

        $isOver = $automation->trigger->time()
            ->filter(static fn (TimeTriggerData $time): bool => ! $time->isRepeating() && $time->moment()->isPast())
            ->isDefined();
        $hasUsedOnce = $automation->limit->is(Limit::Once) && $automation->lastRunAt->isDefined();

        return new ChatAutomationData(
            id: $automation->id,
            title: $automation->title,
            status: $automation->status->label(),
            isOn: $isOn,
            needsSomeone: $automation->status->is(AutomationStatus::NeedsYou),
            nextAt: $automation->nextAt->map(static fn (string $at): string => Carbon::parse($at)->toIso8601String()),
            trigger: self::triggerOf($automation, $names, $events),
            actionKey: $automation->action->key,
            actionLabel: $action
                ->map(static fn (ActionDescriptionData $one): string => $one->label)
                ->getOrElse(__('chat.automations.action_gone')),
            text: Option::fromArraysValue($automation->action->input, 'text'),
            version: $automation->version,
            limit: $automation->limit,
            historyVersion: $automation->historyVersion,
            updateHref: ReaderActionAddress::of(UpdateAutomationCommand::class, $automation->id),
            switch: Option::when(
                $isOn || (! $isOver && ! $hasUsedOnce),
                static fn (): PageActionData => self::switchOf($automation, ! $isOn),
            ),
            delete: PageActionData::deleteThrough(
                DeleteAutomationCommand::class,
                $automation->id,
                __('chat.automations.delete_question', ['title' => $automation->title]),
                __('chat.automations.deleted'),
            ),
            actionInput: $automation->action->input,
            actionDetails: $details,
        );
    }

    /**
     * The action that turns the automation on or off, from the version the row shows.
     */
    private static function switchOf(AutomationContract $automation, bool $isOn): PageActionData
    {
        $label = $isOn ? __('chat.automations.turn_on') : __('chat.automations.turn_off');

        return PageActionData::ofCommand(
            $label,
            SwitchAutomationCommand::class,
            $automation->id,
            [
                'isOn' => (int) $isOn,
                'version' => $automation->version,
            ],
        );
    }
}
