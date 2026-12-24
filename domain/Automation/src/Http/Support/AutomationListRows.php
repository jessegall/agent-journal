<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Enums\IconStatus;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\AutomationListItemData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\TriggerRegistry;

/**
 * The automation rows of one page, with additional chats checked together before showing the definitions.
 */
final readonly class AutomationListRows
{
    public function __construct(
        private AutomationHomePages $places,
        private ActorNameReader $names,
        private ActionRegistry $actions,
        private TriggerRegistry $triggers,
        private CheckDisplay $checks,
    ) {}

    /**
     * The rows with the words of their triggers and actions.
     *
     * @param  Actor  $viewer
     * @param  list<Automation>  $records
     * @return list<AutomationListItemData>
     */
    public function items(Actor $viewer, array $records): array
    {
        $references = [];
        $speakers = [];

        foreach ($records as $record) {
            $reach = $record->reach();

            foreach ([...$reach->source, ...$reach->destination] as $place) {
                $references[] = $place->toText();
            }

            array_push($speakers, ...$record->said_actor_id);
        }

        $visible = $this->places->visiblePlaces($viewer, $references);
        $names = $this->names->namesOf($speakers);
        $events = $this->triggers->labels();

        return array_map($this->itemOf($viewer, ?, $visible, $names, $events), $records);
    }

    /**
     * A row with any restricted parts of the definition withheld.
     *
     * @param  Automation  $record
     * @param  array<string, string>  $visible
     * @param  array<string, string>  $names
     * @param  array<string, string>  $events
     * @return AutomationListItemData
     */
    private function itemOf(
        Actor $viewer,
        Automation $record,
        array $visible,
        array $names,
        array $events,
    ): AutomationListItemData {
        $reach = $record->reach();
        $restricted = false;

        foreach ([...$reach->source, ...$reach->destination] as $place) {
            $restricted = $restricted || ! isset($visible[$place->toText()]);
        }

        $check = $this->checks->of($viewer, $record);
        $restricted = $restricted || ($record->trigger->check()->isDefined() && $check->isEmpty());
        $item = $restricted ? $this->restrictedItem($record) : $this->definitionItem($record, $names, $events);

        foreach ($restricted ? [] : $check as $display) {
            $state = match ($display->status->getOrElse(CheckStatus::Waiting)) {
                CheckStatus::Passing => IconStatus::Done,
                CheckStatus::Running => IconStatus::Working,
                CheckStatus::Waiting => IconStatus::Waiting,
                CheckStatus::Failing, CheckStatus::CouldNotRun => IconStatus::Failed,
            };
            $item = $item->withIconStatus($state, $display->label)->withActions([...$display->run]);

            if ($record->status->is(AutomationStatus::On) || $record->status->is(AutomationStatus::Off)) {
                return $item->withCheckTime($display->at);
            }
        }

        return match ($record->status) {
            AutomationStatus::On, AutomationStatus::Draft => $item,
            AutomationStatus::Off => $item->withIconStatus(IconStatus::Faint, $record->status->label()),
            AutomationStatus::Done => $item->withIconStatus(IconStatus::Done, $record->status->label()),
            AutomationStatus::NeedsYou => $item->withIconStatus(IconStatus::Waiting, $record->status->label()),
        };
    }

    /**
     * The definition of an automation whose places are readable.
     *
     * @param  Automation  $record
     * @param  array<string, string>  $names
     * @param  array<string, string>  $events
     * @return AutomationListItemData
     */
    private function definitionItem(Automation $record, array $names, array $events): AutomationListItemData
    {
        $icon = match ($record->trigger->type) {
            TriggerType::Time => Icon::Clock,
            TriggerType::Said => Icon::Speech,
            TriggerType::Event, TriggerType::Check => Icon::Effort,
        };

        $label = $record->trigger->check()->isDefined() ? $record->title : $record->trigger->listLabel($names, $events);
        $action = $this->actions->available($record->action->key);

        $actionLabel = $action->map(static fn (Action $provider): string => $provider->describe()->label)
            ->getOrElse(__('automation.page.unavailable_action'));

        $line = Option::fromValue($record->action->input['text'] ?? null)
            ->map(static fn (mixed $text): string => __('automation.page.action_with_text', [
                'action' => $actionLabel,
                'text' => $text,
            ]))
            ->getOrElse($actionLabel);

        $href = route('automations.show', $record->id);

        return new AutomationListItemData(
            key: $record->id,
            label: $label,
            line: new Some($line),
            icon: $icon,
            href: new Some($href),
            section: new Some($record->place),
        );
    }

    /**
     * The row shown when the viewer cannot read a chat named in a definition.
     */
    private function restrictedItem(Automation $record): AutomationListItemData
    {
        $href = route('automations.show', $record->id);

        return new AutomationListItemData(
            key: $record->id,
            label: __('automation.restricted'),
            line: new None(),
            icon: Icon::Effort,
            href: new Some($href),
            section: new Some($record->place),
        );
    }
}
