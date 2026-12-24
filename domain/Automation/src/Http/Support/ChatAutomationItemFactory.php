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
use Domain\Automation\Support\ServiceUses;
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
        private array $insertedTextNames,
        private array $integrations = [],
    ) {}

    /**
     * The automation as its place in the list shows it.
     *
     * @param  AutomationContract  $automation
     * @return ChatAutomationData
     */
    public function itemOf(AutomationContract $automation): ChatAutomationData
    {
        $action = Option::fromArraysValue($this->actions, $automation->action->key);
        $review = Option::fromArraysValue($this->reviews, $automation->id);
        $check = Option::fromArraysValue($this->checks, $automation->id);
        $isOn = $automation->status->is(AutomationStatus::On);
        $sourceId = $automation->trigger->sourceInbox();
        $destinationId = Option::fromArraysValue($automation->action->input, 'to');
        $source = $sourceId->flatMap(Option::fromArraysValue($this->places, ?));
        $destination = $destinationId->flatMap(Option::fromArraysValue($this->places, ?));

        $restricted = ($sourceId->isDefined() && $source->isEmpty())
            || ($destinationId->isDefined() && $destination->isEmpty())
            || ($automation->trigger->check()->isDefined() && $check->isEmpty());

        $title = $restricted ? __('automation.restricted') : $automation->title;

        $trigger = $restricted
            ? new ChatAutomationTriggerData(TriggerType::Time)
            : $this->triggerOf($automation, $check);

        $label = $action->map(static fn (ActionDescriptionData $one): string => $one->label)
            ->getOrElse(__('automation.chat.action_gone'));

        $text = $restricted ? new None() : Option::fromArraysValue($automation->action->input, 'text');
        $actionLabel = $restricted ? '' : $label;
        $actionKey = $restricted ? '' : $automation->action->key;

        $recipient = $action
            ->filter(static fn (ActionDescriptionData $one): bool => $one->namesRecipient)
            ->flatMap(fn (): Option => Option::fromArraysValue($this->names, $automation->action->recipientId));

        $madeBy = Option::when(
            $automation->actorId !== $this->viewerId,
            fn (): string => __('automation.page.made_by', [
                'name' => $this->names[$automation->actorId] ?? __('automation.page.unknown_maker'),
            ]),
        );

        $isOver = $automation->trigger->time()
            ->filter(static fn (TimeTriggerData $time): bool => ! $time->isRepeating() && $time->moment()->isPast())
            ->isDefined();

        $hasUsedOnce = $automation->limit->is(Limit::Once) && $automation->lastRunAt->isDefined();

        return new ChatAutomationData(
            id: $automation->id,
            number: $automation->number,
            title: $title,
            status: $automation->status->label(),
            isOn: $isOn,
            needsSomeone: $automation->status->is(AutomationStatus::NeedsYou),
            nextAt: $restricted
                ? new None()
                : $automation->nextAt->map(static fn (string $at): string => Carbon::parse($at)->toIso8601String()),
            trigger: $trigger,
            when: $restricted ? '' : $automation->trigger->pageLabel($this->names, $this->events),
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
                __('automation.chat.delete_question', ['title' => $title]),
                __('automation.chat.deleted'),
            ),
            actionInput: $restricted ? [] : $automation->action->input,
            actionDetails: $restricted ? [] : $this->detailsOf($automation),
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
            integrations: $restricted ? [] : $this->integrationsOf($automation),
        );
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
            new ServiceUses($automation->integrations),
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
        foreach ($automation->trigger->check() as $check) {
            $targetName = $display->flatMap(static fn (CheckDisplayData $one): Option => $one->targetName);

            return ChatAutomationTriggerData::ofCheck(
                $check,
                $automation->title,
                $this->insertedTextNames,
                $targetName,
            );
        }

        foreach ($automation->trigger->event() as $event) {
            $label = $this->events[$event->key] ?? __('automation.chat.trigger_gone');

            return ChatAutomationTriggerData::ofEvent($event, $label);
        }

        return $automation->trigger->said()
            ->map(ChatAutomationTriggerData::ofWords(?, $this->names))
            ->getOrCall(static fn () => ChatAutomationTriggerData::ofTime($automation->trigger->time()->get()));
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
