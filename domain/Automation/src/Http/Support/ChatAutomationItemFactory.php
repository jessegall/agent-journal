<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use App\Http\Enums\CreationFieldType;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\AutomationIntegrationData;
use Domain\Automation\Data\ChatAutomationData;
use Domain\Automation\Data\ChatAutomationPlaceData;
use Domain\Automation\Data\ChatAutomationTriggerData;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Data\ReachReview;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Dto\ActionForm;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Support\ServiceUseBag;
use Illuminate\Support\Carbon;

/**
 * Makes the automations of a chat as its card lists them for one viewer, from what was read for all of them together.
 */
final readonly class ChatAutomationItemFactory
{
    /**
     * @param  string  $viewerId
     * @param  array<string, string>  $names  the name of each actor by its id
     * @param  array<string, string>  $events  the label of each event by its key
     * @param  array<string, ActionDescriptionData>  $actions  by their key; one is missing while its domain is off
     * @param  array<string, ActionForm>  $forms  the forms of the actions that have fields of their own, by their key
     * @param  array<string, ChatAutomationPlaceData>  $places  the other chats the viewer may read, by their id
     * @param  array<string, ReachReview>  $reviews  by the id of the automation
     * @param  array<string, CheckDisplayData>  $checks  by the id of the automation
     * @param  array<string, string>  $destinationIds  the id of the chat each automation writes in, by the id of the
     *                                                 automation; one that writes in no other is missing
     * @param  array<string, string>  $insertedTextNames  the name of each secret by its token
     * @param  array<string, ServiceStanding>  $integrations  by the reference an automation names each with
     */
    public function __construct(
        private string $viewerId,
        private array $names,
        private array $events,
        private array $actions,
        private array $forms,
        private array $places,
        private array $reviews,
        private array $checks,
        private array $destinationIds,
        private array $insertedTextNames,
        private array $integrations = [],
    ) {}

    /**
     * The automation as the list shows it; one that names a chat or folder the viewer cannot read shows none of what it
     * does.
     */
    public function itemOf(AutomationContract $automation): ChatAutomationData
    {
        $action = $automation->action;
        $trigger = $automation->trigger;
        $check = Option::fromArraysValue($this->checks, $automation->id);
        $sourceId = $trigger->sourceInbox();
        $destinationId = Option::fromArraysValue($this->destinationIds, $automation->id);
        $source = $sourceId->flatMap(Option::fromArraysValue($this->places, ?));
        $destination = $destinationId->flatMap(Option::fromArraysValue($this->places, ?));

        $isRestricted = $sourceId->isDefined() !== $source->isDefined()
            || $destinationId->isDefined() !== $destination->isDefined()
            || $trigger->isCheck() !== $check->isDefined();

        if ($isRestricted) {
            return $this->restrictedItem($automation);
        }

        $description = Option::fromArraysValue($this->actions, $action->key);

        return ChatAutomationData::from([
            ...$this->standingOf($automation, $automation->title),
            'nextAt' => $automation->nextAt->map(self::momentOf(...)),
            'trigger' => $this->triggerOf($automation, $check),
            'when' => $trigger->pageLabel($this->names, $this->events),
            'actionKey' => $action->key,
            'actionLabel' => $description->map(static fn (ActionDescriptionData $one): string => $one->label)
                ->getOrElse(__('automation.chat.action_gone')),
            'text' => Option::fromArraysValue($action->input, 'text'),
            'limit' => $automation->limit,
            'historyVersion' => $automation->historyVersion,
            'switch' => $this->switchFor($automation),
            'actionInput' => $action->input,
            'actionDetails' => $this->detailsOf($automation),
            'source' => $source,
            'destination' => $destination,
            'recipient' => $description
                ->filter(static fn (ActionDescriptionData $one): bool => $one->namesRecipient)
                ->flatMap(fn (): Option => Option::fromArraysValue($this->names, $action->recipientId)),
            'check' => $check,
            'integrations' => $this->integrationsOf($automation),
        ]);
    }

    /**
     * The automation without what it does, for a viewer who cannot read all it names.
     */
    private function restrictedItem(AutomationContract $automation): ChatAutomationData
    {
        return ChatAutomationData::from([
            ...$this->standingOf($automation, __('automation.restricted')),
            'trigger' => ['type' => TriggerType::Time],
            'when' => '',
            'actionKey' => '',
            'actionLabel' => '',
            'limit' => Limit::None,
            'historyVersion' => 0,
            'restricted' => true,
        ]);
    }

    /**
     * What everyone who sees the automation reads of it: how it stands, who made it and what the viewer may decide.
     *
     * @param  AutomationContract  $automation
     * @param  string  $title
     * @return array<string, mixed>
     */
    private function standingOf(AutomationContract $automation, string $title): array
    {
        $review = Option::fromArraysValue($this->reviews, $automation->id);

        $madeBy = Option::when(
            $automation->actorId !== $this->viewerId,
            fn (): string => __('automation.page.made_by', [
                'name' => $this->names[$automation->actorId] ?? __('automation.page.unknown_maker'),
            ]),
        );

        return [
            'id' => $automation->id,
            'number' => $automation->number,
            'title' => $title,
            'status' => $automation->status->label(),
            'isOn' => $automation->status->is(AutomationStatus::On),
            'needsSomeone' => $automation->status->is(AutomationStatus::NeedsYou),
            'version' => $automation->version,
            'updateHref' => ReaderActionAddress::of(UpdateAutomationCommand::class, $automation->id),
            'href' => route('automations.show', $automation->id),
            'delete' => PageActionData::deleteThrough(
                DeleteAutomationCommand::class,
                $automation->id,
                __('automation.chat.delete_question', ['title' => $title]),
                __('automation.chat.deleted'),
            ),
            'hasReview' => $review->isDefined(),
            'approve' => $review->filter(static fn (ReachReview $one): bool => $one->mayApprove)
                ->map(static fn (): PageActionData => self::decisionOf($automation, true)),
            'decline' => $review->filter(static fn (ReachReview $one): bool => $one->mayDecline)
                ->map(static fn (): PageActionData => self::decisionOf($automation, false)),
            'madeBy' => $madeBy,
        ];
    }

    /**
     * The switch of the automation; none while it waits for a decision, or when turning it on would run nothing.
     *
     * @param  AutomationContract  $automation
     * @return Option<PageActionData>
     */
    private function switchFor(AutomationContract $automation): Option
    {
        $isOn = $automation->status->is(AutomationStatus::On);
        $isUsed = $automation->limit->is(Limit::Once) && $automation->lastRunAt->isDefined();

        $isOver = $automation->trigger->time()
            ->filter(static fn (TimeTriggerData $time): bool => ! $time->isRepeating() && $time->moment()->isPast())
            ->isDefined();

        return Option::when(
            ! isset($this->reviews[$automation->id]) && ($isOn || (! $isOver && ! $isUsed)),
            static fn (): PageActionData => self::switchOf($automation, ! $isOn),
        );
    }

    /**
     * The time as a page reads it.
     */
    private static function momentOf(string $time): string
    {
        return Carbon::parse($time)->toIso8601String();
    }

    /**
     * The integrations it uses.
     *
     * @param  AutomationContract  $automation
     * @return list<AutomationIntegrationData>
     */
    private function integrationsOf(AutomationContract $automation): array
    {
        return AutomationIntegrationData::listOf(
            new ServiceUseBag($automation->integrations),
            $this->integrations,
            $this->viewerId,
        );
    }

    /**
     * What the saved action will do, in the labels the form uses.
     *
     * @param  AutomationContract  $automation
     * @return array<string, string>
     */
    private function detailsOf(AutomationContract $automation): array
    {
        $form = $this->forms[$automation->action->key] ?? new ActionForm();
        $details = [];

        foreach ($form->fields as $field) {
            $value = $automation->action->input[$field->name] ?? '';

            if ($value !== '') {
                $details[$field->label] = $this->displayedValue($field, $value);
            }
        }

        return $details;
    }

    /**
     * The text of a field or the label of its saved choice.
     */
    private function displayedValue(CreationFieldData $field, string $value): string
    {
        if ($field->type !== CreationFieldType::Choice) {
            return $value;
        }

        $option = array_find($field->options, static fn (CreationOptionData $one): bool => $one->value === $value);

        return $option->label ?? $this->names[$value] ?? __('automation.chat.choice_gone');
    }

    /**
     * What the automation waits for.
     *
     * @param  AutomationContract  $automation
     * @param  Option<CheckDisplayData>  $display  how its check stands
     * @return ChatAutomationTriggerData
     */
    private function triggerOf(AutomationContract $automation, Option $display): ChatAutomationTriggerData
    {
        $trigger = $automation->trigger;

        foreach ($trigger->check() as $check) {
            $targetName = $display->flatMap(static fn (CheckDisplayData $one): Option => $one->targetName);

            return ChatAutomationTriggerData::ofCheck(
                $check,
                $automation->title,
                $this->insertedTextNames,
                $targetName,
            );
        }

        foreach ($trigger->event() as $event) {
            $label = $this->events[$event->key] ?? __('automation.chat.trigger_gone');

            return ChatAutomationTriggerData::ofEvent($event, $label);
        }

        foreach ($trigger->said() as $said) {
            return ChatAutomationTriggerData::ofWords($said, $this->names);
        }

        return ChatAutomationTriggerData::ofTime($trigger->time()->get());
    }

    /**
     * One answer to the current request, for the responsible user.
     */
    private static function decisionOf(AutomationContract $automation, bool $approved): PageActionData
    {
        $label = $approved ? __('automation.chat.approve') : __('automation.chat.decline');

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
        $label = $isOn ? __('automation.chat.turn_on') : __('automation.chat.turn_off');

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
