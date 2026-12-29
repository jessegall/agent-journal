<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\SourceOf;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Enums\Icon;
use Domain\Automation\Attributes\TriggeredOn;
use Domain\Automation\Contracts\Trigger;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Exceptions\RegistrationConflict;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Validation\ValidationException;
use Illuminate\Container\Attributes\Scoped;

/**
 * The event triggers supplied by enabled domains.
 */
#[Scoped]
final readonly class TriggerRegistry
{
    public function __construct(private Journal $journal, private PlaceAccessRegistry $places) {}

    /**
     * @param  string  $key
     * @return Option<Trigger> The installed provider of the saved key.
     */
    public function find(string $key): Option
    {
        return Option::fromArraysValue($this->classes(), $key)
            ->map(static fn (JournalClass $entry): Trigger => $entry->make());
    }

    /**
     * @param  BusMessage  $event
     * @return list<string> The installed keys that wait for this event.
     */
    public function keysFor(BusMessage $event): array
    {
        $keys = [];

        foreach ($this->classes() as $key => $entry) {
            $trigger = $entry->attribute(TriggeredOn::class);
            $source = Reflector::of($trigger->source)->attribute(SourceOf::class);

            if ($source->event === $event::class) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * The installed keys.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->classes());
    }

    /**
     * @return array<string, string> The labels of the installed keys.
     */
    public function labels(): array
    {
        return array_map(static fn (JournalClass $entry): string => $entry->make()->label(), $this->classes());
    }

    /**
     * The icons of the installed keys.
     *
     * @return array<string, Icon>
     */
    public function icons(): array
    {
        return array_map(static fn (JournalClass $entry): Icon => $entry->make()->icon(), $this->classes());
    }

    /**
     * Refuses an unavailable trigger or a subject outside its place.
     */
    public function assertFits(TriggerData $trigger, Actor $actor, RecordReference $home): void
    {
        foreach ($trigger->event() as $condition) {
            $missing = ValidationException::withMessages(['trigger.key' => __('automation.refused.trigger_type')]);
            $provider = $this->find($condition->key)->getOrThrow($missing);
            $place = $condition->sourceInbox()->map(RecordReference::to(Inbox::class, ?))->getOrElse($home);

            foreach ($condition->subject as $text) {
                $subject = RecordReference::findInText($text);

                $reaches = $this->places->mayRead($actor, $place)
                    && $subject->filter($provider->reaches($place, ?))
                        ->isDefined();

                if (! $reaches) {
                    throw ValidationException::withMessages([
                        'trigger.subject' => __('automation.refused.event_subject'),
                    ]);
                }
            }
        }
    }

    /**
     * @return array<string, JournalClass<Trigger>> The providers indexed by their saved keys.
     */
    private function classes(): array
    {
        return $this->journal->extensions()->implementing(Trigger::class)
            ->keyedBy(TriggeredOn::class, 'key', RegistrationConflict::twoClasses(...));
    }
}
