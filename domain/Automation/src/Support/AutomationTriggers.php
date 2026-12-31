<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Engine\Triggers;
use App\Engine\Triggers\Contracts\HasWiderTrigger;
use App\Engine\Triggers\Contracts\RoutedTrigger;
use App\Engine\Triggers\TriggerConditionFactory;
use App\Engine\Triggers\TriggerRegistry;
use App\Enums\Icon;
use Domain\Automation\Attributes\TriggeredOn;
use Domain\Automation\Contracts\Trigger;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Exceptions\RegistrationConflict;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The triggers of the engine an automation can wait for, with those an installed extension declares the older way.
 */
#[Scoped]
final readonly class AutomationTriggers
{
    public function __construct(
        private Journal $journal,
        private PlaceAccessRegistry $places,
        private TriggerRegistry $triggers,
        private TriggerConditionFactory $conditions,
    ) {}

    /**
     * The keys that wait for this event.
     *
     * @param  BusMessage  $event
     * @return list<string>
     */
    public function keysFor(BusMessage $event): array
    {
        $keys = array_filter($this->triggers->keysOn($event::class), $this->isRouted(...));

        foreach ($this->declared() as $key => $entry) {
            $source = Reflector::of($entry->attribute(TriggeredOn::class)->source)->attribute(SourceOf::class);

            if ($source->event === $event::class) {
                $keys[] = $key;
            }
        }

        return array_values($keys);
    }

    /**
     * The keys of what happens to an agent of a chat, which the engine gives.
     *
     * @return list<string>
     */
    public function agentKeys(): array
    {
        return array_values(array_filter($this->triggers->agentKeys(), $this->isOffered(...)));
    }

    /**
     * The keys of what happens to an agent that listen to the event.
     *
     * @param  BusMessage  $event
     * @return list<string>
     */
    public function agentKeysFor(BusMessage $event): array
    {
        return array_values(array_filter($this->triggers->keysOn($event::class), $this->isOffered(...)));
    }

    /**
     * The installed keys.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $routed = array_filter($this->triggers->keys(), $this->isRouted(...));
        $declared = array_keys($this->declared());

        return [...array_values($routed), ...$declared, ...$this->agentKeys()];
    }

    /**
     * The words of each installed key.
     *
     * @return array<string, string>
     */
    public function labels(): array
    {
        $engine = array_intersect_key($this->triggers->labels(), array_flip($this->keys()));

        return [
            ...$engine,
            ...array_map(static fn (JournalClass $entry): string => $entry->make()->label(), $this->declared()),
        ];
    }

    /**
     * The group each installed key is chosen in.
     *
     * @return array<string, string>
     */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->keys() as $key) {
            $groups[$key] = __('core.triggers.groups.other');

            if ($this->triggers->find($key)->isDefined()) {
                $groups[$key] = __($this->triggers->definitionOf($key)->group);
            }
        }

        return $groups;
    }

    /**
     * The icon of each installed key.
     *
     * @return array<string, Icon>
     */
    public function icons(): array
    {
        $engine = array_intersect_key($this->triggers->icons(), array_flip($this->keys()));

        return [
            ...$engine,
            ...array_map(static fn (JournalClass $entry): Icon => $entry->make()->icon(), $this->declared()),
        ];
    }

    /**
     * Whether what happened meets the saved condition; never when its trigger is not installed.
     *
     * @param  EventTriggerData  $condition
     * @param  EventRouteData  $route
     * @param  int  $version  of the automation that waits
     * @return bool
     */
    public function matches(EventTriggerData $condition, EventRouteData $route, int $version): bool
    {
        foreach ($this->declaredOf($condition->key) as $trigger) {
            return $trigger->matches(OccurrenceData::ofEvent($route, $version, RunCause::Event), $condition);
        }

        foreach ($this->routedOf($condition->key) as $trigger) {
            return $trigger->matchesRoute($route, $this->conditions->saved($condition->row()));
        }

        return false;
    }

    /**
     * Whether the subject still belongs to the place; never when the trigger is not installed.
     */
    public function reaches(string $key, RecordReference $place, RecordReference $subject): bool
    {
        foreach ($this->declaredOf($key) as $trigger) {
            return $trigger->reaches($place, $subject);
        }

        foreach ($this->routedOf($key) as $trigger) {
            return $trigger->reaches($place, $subject);
        }

        return false;
    }

    /**
     * Whether the values fill in everything the trigger of the key needs.
     *
     * @param  string  $key
     * @param  array<string, mixed>  $condition
     * @return bool
     */
    public function isWhole(string $key, array $condition): bool
    {
        if (! $this->isOffered($key)) {
            return true;
        }

        foreach ($this->triggers->conditionOf($key) as $class) {
            return Validator::make([
                ...$condition,
                'key' => $key,
            ], $class::getValidationRules($condition))->passes();
        }

        return false;
    }

    /**
     * Refuses an unavailable trigger or a subject outside its place.
     */
    public function assertFits(TriggerData $trigger, Actor $actor, RecordReference $home): void
    {
        foreach ($trigger->event() as $condition) {
            if (! in_array($condition->key, $this->keys(), true)) {
                throw ValidationException::withMessages(['trigger.key' => __('automation.refused.trigger_type')]);
            }

            $this->assertCondition($condition, $actor);

            $place = $condition->sourceInbox()->map(RecordReference::to(Inbox::class, ?))->getOrElse($home);

            foreach ($condition->subject as $text) {
                $subject = RecordReference::findInText($text);

                $reaches = $this->places->mayRead($actor, $place)
                    && $subject->filter($this->reaches($condition->key, $place, ?))->isDefined();

                if (! $reaches) {
                    throw ValidationException::withMessages([
                        'trigger.subject' => __('automation.refused.event_subject'),
                    ]);
                }
            }
        }
    }

    /**
     * Refuses values the trigger does not ask, and those it asks that do not fit.
     *
     * @param  EventTriggerData  $condition
     * @param  Actor  $actor
     * @return void
     *
     * @throws ValidationException
     */
    private function assertCondition(EventTriggerData $condition, Actor $actor): void
    {
        if ($this->isOffered($condition->key)) {
            $this->conditions->checkedRow($condition->row(), $actor);

            return;
        }

        if ($condition->condition !== []) {
            throw ValidationException::withMessages(['trigger.condition' => __('core.triggers.refused.unknown_field')]);
        }
    }

    /**
     * Whether the engine gives the key as something that happens to an agent, and a rule of a chat has no wider one.
     */
    private function isOffered(string $key): bool
    {
        return $this->triggers->happensToAgent($key) && ! $this->triggers->isOfType($key, HasWiderTrigger::class);
    }

    /**
     * Whether the engine gives the key as something that happens in a record.
     */
    private function isRouted(string $key): bool
    {
        return $this->routedOf($key)->isDefined();
    }

    /**
     * The routed trigger of the engine with the key.
     *
     * @param  string  $key
     * @return Option<RoutedTrigger>
     */
    private function routedOf(string $key): Option
    {
        foreach ($this->triggers->find($key) as $trigger) {
            if ($trigger instanceof RoutedTrigger) {
                return new Some($trigger);
            }
        }

        return new None();
    }

    /**
     * The trigger an extension declares for the key.
     *
     * @param  string  $key
     * @return Option<Trigger>
     */
    private function declaredOf(string $key): Option
    {
        return Option::fromArraysValue($this->declared(), $key)
            ->map(static fn (JournalClass $entry): Trigger => $entry->make());
    }

    /**
     * The triggers extensions declare for automations alone, by their key; one the engine has too is refused.
     *
     * @return array<string, JournalClass<Trigger>>
     */
    private function declared(): array
    {
        $declared = $this->journal->extensions()->implementing(Trigger::class)
            ->keyedBy(TriggeredOn::class, 'key', RegistrationConflict::twoClasses(...));

        foreach ($declared as $key => $entry) {
            foreach ($this->triggers->find($key) as $engine) {
                throw RegistrationConflict::twoClasses($key, $engine::class, $entry->name);
            }
        }

        return $declared;
    }
}
