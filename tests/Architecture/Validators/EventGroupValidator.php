<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\States\Contracts\Events\Event;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Judges how events form groups: each implements the one base event of its domain, or of its subject in Core; every
 * group interface has events and declares what they all carry; events whose names share a stem share a group; a
 * listener receives only what its type names. Each file keeps the events it declares in an event folder and the group
 * interfaces it declares in a Contracts folder. Without folders of its own it judges the project: the Events folders
 * of app's subjects and of the domains.
 *
 * @extends ArchitectureValidator<array{type: string, class: string, folder: string}>
 */
final readonly class EventGroupValidator extends ArchitectureValidator
{
    /**
     * @param  list<string>  $eventFolders  the folders that hold events; none judges the project's
     * @param  list<string>  $domainEventFolders  the folders that must hold exactly one base; none judges the domains'
     */
    public function __construct(private array $eventFolders = [], private array $domainEventFolders = []) {}

    public function key(): string
    {
        if ($this->eventFolders === [] && $this->domainEventFolders === []) {
            return 'event-groups:1';
        }

        return 'event-groups:1-'.sha1(serialize([$this->eventFolders, $this->domainEventFolders]));
    }

    public function collect(ParsedFile $file): array
    {
        $folder = dirname($file->path);
        $classes = array_filter($file->classNames(), ParsedFile::isLoadable(...));
        $facts = [];

        foreach ($classes as $class) {
            $type = ParsedFile::reflectionOf($class);

            if (! $type->isSubclassOf(Event::class)) {
                continue;
            }

            if ($type->isInterface() && self::isContract($file->path)) {
                $facts[] = ['type' => 'group', 'class' => $class, 'folder' => $folder];
            }

            if ($type->isInstantiable() && in_array($folder, $this->eventFolders(), true)) {
                $facts[] = ['type' => 'event', 'class' => $class, 'folder' => $folder];
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<array{type: string, class: string, folder: string}>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $events = $this->eventsIn($facts);
        $groups = $this->groupsIn($facts);

        return [
            ...$this->baseFaults($events),
            ...$this->domainBaseFaults($facts),
            ...$this->emptyGroupFaults($events, $groups),
            ...$this->stemFaults($events, $groups),
            ...$this->sharedPropertyFaults($events, $groups),
        ];
    }

    public function message(): string
    {
        return 'Give every event the one base event of its domain, and let events that belong together join a group.';
    }

    /**
     * Every concrete event class the facts hold.
     *
     * @param  array<string, list<array{type: string, class: string, folder: string}>>  $facts
     * @return list<class-string<Event>>
     */
    public function eventsIn(array $facts): array
    {
        return $this->classesOf($facts, 'event');
    }

    /**
     * Every interface of a Contracts folder that extends Event.
     *
     * @param  array<string, list<array{type: string, class: string, folder: string}>>  $facts
     * @return list<class-string>
     */
    public function groupsIn(array $facts): array
    {
        return $this->classesOf($facts, 'group');
    }

    /**
     * @param  list<class-string<Event>>  $events
     * @return list<string>
     */
    public function baseFaults(array $events): array
    {
        $faults = [];

        foreach ($events as $event) {
            $bases = self::basesOf($event);

            if (count($bases) !== 1) {
                $faults[] = $bases === []
                    ? "{$event} implements no base event"
                    : "{$event} implements several base events: ".implode(', ', $bases);

                continue;
            }

            $eventNamespace = ParsedFile::reflectionOf($event)->namespaceName();

            if (ParsedFile::reflectionOf($bases[0])->namespaceName() !== $eventNamespace) {
                $faults[] = "{$event} implements {$bases[0]}, the base of another domain or subject";
            }
        }

        return $faults;
    }

    /**
     * @param  array<string, list<array{type: string, class: string, folder: string}>>  $facts
     * @return list<string>
     */
    public function domainBaseFaults(array $facts): array
    {
        $faults = [];

        foreach ($this->domainFolders() as $folder) {
            $count = count(self::baseNamesIn($facts, $folder));

            if ($count !== 1) {
                $faults[] = "{$folder} has {$count} base events instead of one";
            }
        }

        return $faults;
    }

    /**
     * @param  list<class-string<Event>>  $events
     * @param  list<class-string>  $groups
     * @return list<string>
     */
    public function emptyGroupFaults(array $events, array $groups): array
    {
        $empty = array_filter($groups, fn (string $group) => ! self::isJoinedBy($group, $events));

        return array_values(array_map(fn (string $group) => "{$group} is a group no event joins", $empty));
    }

    /**
     * Events of one base whose names begin with the same two words: a group nobody wrote down, unless they share
     * an interface of their own.
     *
     * @param  list<class-string<Event>>  $events
     * @param  list<class-string>  $groups
     * @return list<string>
     */
    public function stemFaults(array $events, array $groups): array
    {
        $byStem = [];

        foreach ($events as $event) {
            $shortName = ParsedFile::reflectionOf($event)->shortName();
            $words = self::regexSplit('/(?=[A-Z])/', $shortName, -1, PREG_SPLIT_NO_EMPTY);

            if (count($words) >= 3) {
                $byStem[(self::baseOf($event) ?? '').'|'.$words[0].$words[1]][] = $event;
            }
        }

        $faults = [];

        foreach ($byStem as $stem => $stemEvents) {
            if (count($stemEvents) > 1 && self::sharedGroups($stemEvents, $events, $groups) === []) {
                $faults[] = explode('|', $stem)[1].' events share no group: '.implode(', ', $stemEvents);
            }
        }

        return $faults;
    }

    /**
     * A property every event of a group declares with the same type that the group's interface leaves out, so a
     * listener typed on the group cannot read what all its events carry.
     *
     * @param  list<class-string<Event>>  $events
     * @param  list<class-string>  $groups
     * @return list<string>
     */
    public function sharedPropertyFaults(array $events, array $groups): array
    {
        $faults = [];
        $bases = array_filter(array_map(self::baseOf(...), $events));
        $judged = array_values(array_unique([...$bases, ...$groups]));

        foreach ($judged as $group) {
            $members = array_values(array_filter($events, fn (string $event) => self::joins($event, $group)));

            if (count($members) < 2) {
                continue;
            }

            $shared = array_intersect(...array_map(self::propertiesOf(...), $members));

            foreach (array_diff($shared, self::propertiesOf($group)) as $property) {
                $faults[] = "{$group}: every event of it has {$property}, so the group declares it";
            }
        }

        return $faults;
    }

    /**
     * A listener wired to an event its type does not name receives it through a list kept by hand. The wiring is what
     * the running app registered, so the test hands it over.
     *
     * @param  array<string, list<string>>  $wiring  each event with its listeners written as Class@method
     * @return list<string>
     */
    public static function wiringFaults(array $wiring): array
    {
        $faults = [];

        foreach ($wiring as $event => $listeners) {
            foreach ($listeners as $listener) {
                [$class, $method] = explode('@', $listener) + [1 => 'handle'];

                if (! ParsedFile::isLoadable($class)) {
                    continue;
                }

                $declared = ParsedFile::reflectionOf($class)->method($method)->parameters()[0]->type();
                $type = $declared->filter(fn (DeclaredType $one) => $one->isNamed())
                    ->map(fn (DeclaredType $one) => $one->name())
                    ->getOrElse('');

                if ($type === '') {
                    $faults[] = "{$listener} is typed on a list of events in place of their group";

                    continue;
                }

                $isNamed = ParsedFile::isLoadable($event)
                    && in_array($type, ParsedFile::reflectionOf($event)->typeNames(), true);

                if (! $isNamed) {
                    $faults[] = "{$listener} hears {$event} through a list, not through its type {$type}";
                }
            }
        }

        return $faults;
    }

    /**
     * The folders that hold events: the given ones, or the Events folders of app's subjects and of the domains.
     *
     * @return list<string>
     */
    private function eventFolders(): array
    {
        if ($this->eventFolders !== []) {
            return $this->eventFolders;
        }

        return [
            ...ParsedFile::filesMatching(base_path('app/*/Events')),
            ...ParsedFile::filesMatching(base_path('app/*/Events/*')),
            ...$this->domainFolders(),
        ];
    }

    /**
     * The folders that must hold exactly one base: the given ones, or each domain's Events folder.
     *
     * @return list<string>
     */
    private function domainFolders(): array
    {
        if ($this->domainEventFolders !== []) {
            return $this->domainEventFolders;
        }

        return ParsedFile::filesMatching(base_path('domain/*/src/Events'));
    }

    /**
     * @param  array<string, list<array{type: string, class: string, folder: string}>>  $facts
     * @return list<class-string>
     */
    private function classesOf(array $facts, string $type): array
    {
        $classes = [];

        foreach ($facts as $kept) {
            foreach ($kept as $fact) {
                if ($fact['type'] === $type) {
                    $classes[] = $fact['class'];
                }
            }
        }

        sort($classes);

        return $classes;
    }

    /**
     * The distinct base events of the events that lie directly in the folder.
     *
     * @param  array<string, list<array{type: string, class: string, folder: string}>>  $facts
     * @return list<class-string>
     */
    private static function baseNamesIn(array $facts, string $folder): array
    {
        $bases = [];

        foreach ($facts as $kept) {
            foreach ($kept as $fact) {
                if ($fact['type'] === 'event' && $fact['folder'] === $folder) {
                    $bases[] = self::baseOf($fact['class']);
                }
            }
        }

        return array_values(array_unique(array_filter($bases)));
    }

    /**
     * @param  list<class-string<Event>>  $events
     */
    private static function isJoinedBy(string $group, array $events): bool
    {
        return array_any($events, fn (string $event) => self::joins($event, $group));
    }

    /**
     * Whether the event implements the group.
     *
     * @param  class-string<Event>  $event
     */
    private static function joins(string $event, string $group): bool
    {
        return in_array($group, ParsedFile::reflectionOf($event)->typeNames(), true);
    }

    /**
     * The groups all of the stem's events join, among groups whose events share one base.
     *
     * @param  list<class-string<Event>>  $stemEvents
     * @param  list<class-string<Event>>  $events
     * @param  list<class-string>  $groups
     * @return list<class-string>
     */
    private static function sharedGroups(array $stemEvents, array $events, array $groups): array
    {
        $ofOneBase = array_filter($groups, fn (string $group) => self::baseCountOf($group, $events) === 1);

        return array_values(array_filter(
            $ofOneBase,
            fn (string $group) => array_all($stemEvents, fn (string $event) => self::joins($event, $group)),
        ));
    }

    /**
     * How many distinct bases the events of the group have.
     *
     * @param  list<class-string<Event>>  $events
     */
    private static function baseCountOf(string $group, array $events): int
    {
        $members = array_filter($events, fn (string $event) => self::joins($event, $group));

        return count(array_unique(array_map(self::baseOf(...), $members)));
    }

    /**
     * The base event the event implements, when it implements one.
     *
     * @param  class-string<Event>  $event
     * @return class-string|null
     */
    private static function baseOf(string $event): string|null
    {
        return self::basesOf($event)[0] ?? null;
    }

    /**
     * The base events the event implements: the event interfaces declared in an Events folder, a domain's own or a
     * subject's of Core.
     *
     * @param  class-string<Event>  $event
     * @return list<class-string>
     */
    private static function basesOf(string $event): array
    {
        $typeNames = array_filter(
            ParsedFile::reflectionOf($event)->typeNames(),
            fn (string $type) => $type !== Event::class
                && ParsedFile::reflectionOf($type)->isInterface()
                && ParsedFile::reflectionOf($type)->isSubclassOf(Event::class)
                && self::isEventsNamespace(ParsedFile::reflectionOf($type)->namespaceName()),
        );

        return array_values($typeNames);
    }

    /**
     * Each public instance property of the type, written as its name and declared type.
     *
     * @param  class-string  $type
     * @return list<string>
     */
    private static function propertiesOf(string $type): array
    {
        $properties = ParsedFile::reflectionOf($type)->properties();
        $public = array_filter(
            $properties,
            fn (ReflectedProperty $property) => $property->isPublic() && ! $property->isStatic(),
        );

        return array_values(array_map(self::describe(...), $public));
    }

    private static function describe(ReflectedProperty $property): string
    {
        $type = $property->type()->map(fn (DeclaredType $declared) => $declared->text)->getOrElse('untyped');

        return '$'.$property->name().' ('.$type.')';
    }

    private static function isEventsNamespace(string $namespace): bool
    {
        $segments = explode('\\', $namespace);

        return in_array('Events', $segments, true) && ! in_array('Contracts', $segments, true);
    }

    private static function isContract(string $path): bool
    {
        return str_contains($path, '/Contracts/');
    }
}
