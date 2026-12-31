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
use Carbon\CarbonImmutable;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\AutomationListItemData;
use Domain\Automation\Data\CheckDisplayData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationTriggers;

/**
 * Reads the automations of one page as its list shows them, with the chats they name looked up together.
 */
final readonly class AutomationListItemReader
{
    public function __construct(
        private AutomationHomePages $places,
        private ActorNameReader $names,
        private ActionRegistry $actions,
        private AutomationTriggers $triggers,
        private CheckDisplay $checks,
    ) {}

    /**
     * The items with the words of their triggers and actions.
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
            foreach ($record->reach($this->actions)->otherPlaces() as $place) {
                $references[] = $place->toText();
            }

            array_push($speakers, ...$record->said_actor_id);
        }

        $visible = $this->places->visiblePlaces($viewer, $references);
        $names = $this->names->namesOf($speakers);
        $events = $this->triggers->labels();
        $icons = $this->triggers->icons();
        $lastRuns = AutomationRun::query()->lastWorkOf(array_column($records, 'id'))->get()->keyBy('automation_id');
        $items = [];

        foreach ($records as $record) {
            $check = $this->checks->of($viewer, $record);

            if (! $this->isReadable($record, $visible, $check)) {
                $items[] = self::withStatus(self::restrictedItem($record), $record);

                continue;
            }

            $item = $this->definitionItem($record, $names, $events, $icons);
            $lastRun = Option::fromValue($lastRuns->get($record->id));

            $items[] = self::withStanding($item, $record, $check, $lastRun);
        }

        return $items;
    }

    /**
     * Whether the viewer may read everything the definition names.
     *
     * @param  Automation  $record
     * @param  array<string, string>  $visible
     * @param  Option<CheckDisplayData>  $check
     * @return bool
     */
    private function isReadable(Automation $record, array $visible, Option $check = new None()): bool
    {
        foreach ($record->reach($this->actions)->otherPlaces() as $place) {
            if (! isset($visible[$place->toText()])) {
                return false;
            }
        }

        return $record->trigger->isCheck() === $check->isDefined();
    }

    /**
     * The item with how the automation stands: who it waits for, how its check or its last run ended, or its next time.
     *
     * @param  AutomationListItemData  $item
     * @param  Automation  $record
     * @param  Option<CheckDisplayData>  $check
     * @param  Option<AutomationRun>  $lastRun
     * @return AutomationListItemData
     */
    private static function withStanding(
        AutomationListItemData $item,
        Automation $record,
        Option $check = new None(),
        Option $lastRun = new None(),
    ): AutomationListItemData {
        if ($record->status->isNot(AutomationStatus::On)) {
            return self::withStatus($item, $record);
        }

        foreach ($check as $display) {
            return self::withCheck($item, $display);
        }

        foreach ($lastRun->filter($record->canTryAgain(...)) as $failed) {
            return $item->withIconStatus(IconStatus::Failed, RunStatus::Failed->label())
                ->withMoment(new Some($failed->scheduled_at->toIso8601ZuluString()));
        }

        return $item->withMoment($record->next_at->map(self::momentOf(...)));
    }

    /**
     * The item with the status of the automation, unless it is simply on.
     */
    private static function withStatus(AutomationListItemData $item, Automation $record): AutomationListItemData
    {
        $label = $record->status->label();

        return match ($record->status) {
            AutomationStatus::On, AutomationStatus::Trial => $item,
            AutomationStatus::Off => $item->asPaused($label),
            AutomationStatus::Done => $item->withState($label),
            AutomationStatus::NeedsYou => $item->withIconStatus(IconStatus::Waiting, $label),
        };
    }

    /**
     * The item with how its last check ended.
     */
    private static function withCheck(AutomationListItemData $item, CheckDisplayData $check): AutomationListItemData
    {
        $hasFailed = $check->status->filter(static fn (CheckStatus $one): bool => $one->isFailure())->isDefined();

        if ($hasFailed) {
            return $item->withIconStatus(IconStatus::Failed, $check->label)->withMoment($check->at);
        }

        return $item->withState($check->label)->withMoment($check->at);
    }

    /**
     * The time as a page reads it.
     */
    private static function momentOf(string $time): string
    {
        return CarbonImmutable::parse($time)->toIso8601ZuluString();
    }

    /**
     * The definition of an automation whose places are readable.
     *
     * @param  Automation  $record
     * @param  array<string, string>  $names
     * @param  array<string, string>  $events
     * @param  array<string, Icon>  $icons
     * @return AutomationListItemData
     */
    private function definitionItem(
        Automation $record,
        array $names,
        array $events,
        array $icons,
    ): AutomationListItemData {
        $trigger = $record->trigger;

        $what = $this->actions->available($record->action->key)
            ->map(static fn (Action $provider): string => $provider->describe()->label)
            ->getOrElse(__('automation.page.unavailable_action'));

        return AutomationListItemData::from([
            'key' => $record->id,
            'label' => $record->title,
            'when' => $trigger->listLabel($names, $events),
            'what' => $what,
            'icon' => $trigger->icon($icons),
            'href' => route('automations.show', $record->id),
            'section' => $record->place,
        ]);
    }

    /**
     * The item shown when the viewer cannot read a chat named in a definition.
     */
    private static function restrictedItem(Automation $record): AutomationListItemData
    {
        return AutomationListItemData::from([
            'key' => $record->id,
            'label' => __('automation.restricted'),
            'when' => new None(),
            'what' => new None(),
            'icon' => Icon::Effort,
            'href' => route('automations.show', $record->id),
            'section' => $record->place,
        ]);
    }
}
