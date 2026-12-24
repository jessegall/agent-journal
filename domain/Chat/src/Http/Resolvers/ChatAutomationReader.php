<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use App\Http\Enums\CreationFieldType;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Data\ReachReview;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\TriggerType;
use Domain\Chat\Data\ChatAutomationActionData;
use Domain\Chat\Data\ChatAutomationChoicesData;
use Domain\Chat\Data\ChatAutomationData;
use Domain\Chat\Data\ChatAutomationEventData;
use Domain\Chat\Data\ChatAutomationPlaceData;
use Domain\Chat\Data\ChatAutomationsData;
use Domain\Chat\Data\ChatAutomationSpeakerData;
use Domain\Chat\Data\ChatAutomationTriggerData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\InsertedTextNames;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the shared automation rows and form choices for a chat.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ChatAutomationReader
{
    public function __construct(
        private AutomationApi $automations,
        private ChatPolicy $policy,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
        private CurrentActor $current,
        private InsertedTextNames $insertedTexts,
    ) {}

    /**
     * The selected automations and the form choices for their chat.
     *
     * @param  RecordReference  $place
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return ChatAutomationsData
     */
    public function dataFor(RecordReference $place, Collection $automations): ChatAutomationsData
    {
        $actions = $this->automations->actions();
        $fields = $this->automations->actionFields();
        $events = $this->automations->eventTriggers();
        $memberIds = $this->memberIdsOf($place->id);
        $viewer = $this->current->actor();
        $canChange = $this->policy->write($place->id);
        $destinations = $canChange ? $this->placeChoices(InboxFilters::writableBy($viewer), $place->id) : [];
        $sources = $canChange ? $this->placeChoices(InboxFilters::forActor($viewer), $place->id) : [];
        $ids = array_values($automations->keys()->all());
        $reviews = $this->automations->reviewsFor($viewer, $ids);
        $checkIds = $automations
            ->filter(static fn (AutomationContract $one): bool => $one->trigger->check()->isDefined())
            ->keys()
            ->values()
            ->all();
        $checks = $this->automations->checksFor($viewer, $checkIds);
        $places = $this->visiblePlacesOf($viewer, $automations);
        $actionActors = self::actionActors($automations, $actions);
        $makers = $automations->map(static fn (AutomationContract $one): string => $one->actorId)->values()->all();
        $namedIds = [...$memberIds, ...self::speakersIn($automations), ...$actionActors, ...$makers];
        $names = $this->names->namesOf($namedIds);
        $items = [];
        $eventChoices = [];

        foreach ($events as $key => $label) {
            $eventChoices[] = new ChatAutomationEventData($key, $label);
        }

        foreach ($automations as $automation) {
            $action = Option::fromArraysValue($actions, $automation->action->key);

            $details = self::detailsOf($automation, $fields[$automation->action->key]['fields'] ?? [], $names);
            $review = Option::fromArraysValue($reviews, $automation->id);
            $check = Option::fromArraysValue($checks, $automation->id);

            $items[] = $this->itemOf($automation, $names, $events, $details, $places, $action, $review, $check);
        }

        return new ChatAutomationsData(
            $items,
            self::choicesOf($actions, $fields),
            self::speakersOf($memberIds, $names),
            $canChange,
            $place->toText(),
            ReaderActionAddress::withoutRecord(CreateAutomationCommand::class),
            $destinations,
            $sources,
            $eventChoices,
            $canChange ? $this->automations->checkTargets($viewer, $place) : [],
        );
    }

    /**
     * The draft choices for the viewer who may write in the chat.
     *
     * @param  string  $inboxId
     * @return Option<ChatAutomationChoicesData>
     */
    public function draftChoices(string $inboxId): Option
    {
        if (! $this->policy->write($inboxId)) {
            return new None();
        }

        $actions = array_keys($this->automations->actions());
        $memberIds = $this->memberIdsOf($inboxId);
        $names = $this->names->namesOf($memberIds);
        $speakers = self::speakersOf($memberIds, $names);

        return new Some(new ChatAutomationChoicesData($actions, $speakers));
    }

    /**
     * The chat's member ids, or an empty list when the chat is gone.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function memberIdsOf(string $inboxId): array
    {
        if (trim($inboxId) === '') {
            return [];
        }

        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        return Option::fromValue($inbox)->map(static fn (InboxContract $chat): array => $chat->memberActorIds())
            ->getOrElse([]);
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
     * @param  array<string, string>  $names
     * @return array<string, string>
     */
    private static function detailsOf(AutomationContract $automation, array $fields, array $names): array
    {
        $details = [];

        foreach ($fields as $field) {
            $value = $automation->action->input[$field->name] ?? '';

            if ($value !== '') {
                $details[$field->label] = self::displayedValue($field, $value, $names);
            }
        }

        return $details;
    }

    /**
     * The text of a field or the label of its saved choice.
     *
     * @param  CreationFieldData  $field
     * @param  string  $value
     * @param  array<string, string>  $names
     * @return string
     */
    private static function displayedValue(CreationFieldData $field, string $value, array $names): string
    {
        if ($field->type !== CreationFieldType::Choice) {
            return $value;
        }

        $option = array_find($field->options, static fn (CreationOptionData $one): bool => $one->value === $value);

        return $option->label ?? $names[$value] ?? __('chat.automations.choice_gone');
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
     * The viewer's eligible chats besides the home.
     *
     * @param  InboxFilters  $filters
     * @param  string  $home
     * @return list<ChatAutomationPlaceData>
     */
    private function placeChoices(InboxFilters $filters, string $home): array
    {
        return $this->inboxes->findMany($filters->except($home))->map(self::placeOf(...))->values()->all();
    }

    /** The label and id of a chat already known to be readable. */
    private static function placeOf(InboxContract $inbox): ChatAutomationPlaceData
    {
        return new ChatAutomationPlaceData($inbox->id, $inbox->label);
    }

    /**
     * The additional chats named by the definitions that the viewer can read.
     *
     * @param  Actor  $viewer
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return array<string, ChatAutomationPlaceData>
     */
    private function visiblePlacesOf(Actor $viewer, Collection $automations): array
    {
        $ids = [];

        foreach ($automations as $automation) {
            $destination = Option::fromArraysValue($automation->action->input, 'to');

            array_push($ids, ...$automation->trigger->sourceInbox(), ...$destination);
        }

        if ($ids === []) {
            return [];
        }

        return $this->policy->visibleInboxes($viewer, $ids)->map(self::placeOf(...))->all();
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
            static fn (string $id): ChatAutomationSpeakerData => new ChatAutomationSpeakerData(
                $id,
                $names[$id] ?? __('automation.page.unknown_speaker'),
            ),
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
     * @param  Option<CheckDisplayData>  $display  how its check stands
     * @return ChatAutomationTriggerData
     */
    private function triggerOf(
        AutomationContract $automation,
        array $names,
        array $events,
        Option $display,
    ): ChatAutomationTriggerData {
        foreach ($automation->trigger->check() as $check) {
            $targetName = $display->flatMap(static fn (CheckDisplayData $one): Option => $one->targetName);

            return ChatAutomationTriggerData::ofCheck(
                $check,
                $automation->title,
                $this->insertedTexts->all(),
                $targetName,
            );
        }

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
     * @param  array<string, ChatAutomationPlaceData>  $places  additional chats the viewer may read
     * @param  Option<ActionDescriptionData>  $action  none while its domain is off
     * @param  Option<ReachReview>  $review
     * @param  Option<CheckDisplayData>  $check
     * @return ChatAutomationData
     */
    private function itemOf(
        AutomationContract $automation,
        array $names,
        array $events,
        array $details,
        array $places,
        Option $action,
        Option $review,
        Option $check,
    ): ChatAutomationData {
        $isOn = $automation->status->is(AutomationStatus::On);
        $sourceId = $automation->trigger->sourceInbox();
        $destinationId = Option::fromArraysValue($automation->action->input, 'to');
        $source = $sourceId->flatMap(Option::fromArraysValue($places, ?));
        $destination = $destinationId->flatMap(Option::fromArraysValue($places, ?));

        $restricted = ($sourceId->isDefined() && $source->isEmpty())
            || ($destinationId->isDefined() && $destination->isEmpty())
            || ($automation->trigger->check()->isDefined() && $check->isEmpty());

        $title = $restricted ? __('automation.restricted') : $automation->title;

        $trigger = $restricted
            ? new ChatAutomationTriggerData(TriggerType::Time)
            : $this->triggerOf($automation, $names, $events, $check);

        $label = $action->map(static fn (ActionDescriptionData $one): string => $one->label)
            ->getOrElse(__('chat.automations.action_gone'));

        $text = $restricted ? new None() : Option::fromArraysValue($automation->action->input, 'text');
        $actionLabel = $restricted ? '' : $label;
        $actionKey = $restricted ? '' : $automation->action->key;

        $recipient = $action
            ->filter(static fn (ActionDescriptionData $one): bool => $one->namesRecipient)
            ->flatMap(static fn (): Option => Option::fromArraysValue($names, $automation->action->recipientId));

        $madeBy = Option::when(
            $automation->actorId !== $this->current->actor()->actorId(),
            static fn (): string => __('automation.page.made_by', [
                'name' => $names[$automation->actorId] ?? __('automation.page.unknown_maker'),
            ]),
        );

        $isOver = $automation->trigger->time()
            ->filter(static fn (TimeTriggerData $time): bool => ! $time->isRepeating() && $time->moment()->isPast())
            ->isDefined();

        $hasUsedOnce = $automation->limit->is(Limit::Once) && $automation->lastRunAt->isDefined();

        return new ChatAutomationData(
            id: $automation->id,
            title: $title,
            status: $automation->status->label(),
            isOn: $isOn,
            needsSomeone: $automation->status->is(AutomationStatus::NeedsYou),
            nextAt: $restricted
                ? new None()
                : $automation->nextAt->map(static fn (string $at): string => Carbon::parse($at)->toIso8601String()),
            trigger: $trigger,
            actionKey: $actionKey,
            actionLabel: $actionLabel,
            text: $text,
            version: $automation->version,
            limit: $restricted ? Limit::None : $automation->limit,
            historyVersion: $restricted ? 0 : $automation->historyVersion,
            updateHref: ReaderActionAddress::of(UpdateAutomationCommand::class, $automation->id),
            switch: Option::when(
                ! $restricted && $review->isEmpty() && ($isOn || (! $isOver && ! $hasUsedOnce)),
                static fn (): PageActionData => self::switchOf($automation, ! $isOn),
            ),
            delete: PageActionData::deleteThrough(
                DeleteAutomationCommand::class,
                $automation->id,
                __('chat.automations.delete_question', ['title' => $title]),
                __('chat.automations.deleted'),
            ),
            actionInput: $restricted ? [] : $automation->action->input,
            actionDetails: $restricted ? [] : $details,
            restricted: $restricted,
            hasReview: $review->isDefined(),
            source: $restricted ? new None() : $source,
            destination: $restricted ? new None() : $destination,
            approve: $review->filter(static fn (ReachReview $one): bool => $one->mayApprove)
                ->map(static fn (): PageActionData => self::decisionOf($automation, true)),
            decline: $review->filter(static fn (ReachReview $one): bool => $one->mayDecline)
                ->map(static fn (): PageActionData => self::decisionOf($automation, false)),
            recipient: $restricted ? new None() : $recipient,
            madeBy: $madeBy,
            check: $restricted ? new None() : $check,
        );
    }

    /** One answer to the current request, for the responsible user. */
    private static function decisionOf(AutomationContract $automation, bool $approved): PageActionData
    {
        $label = $approved ? __('chat.automations.approve') : __('chat.automations.decline');

        return PageActionData::ofCommand(
            $label,
            DecideAutomationReachCommand::class,
            $automation->id,
            [
                'version' => $automation->version,
                'approved' => (int) $approved,
            ],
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
