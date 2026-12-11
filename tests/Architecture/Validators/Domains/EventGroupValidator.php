<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedProperty;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Fixtures\EventGroups\Contracts\LonelyGroup;
use Tests\Fixtures\EventGroups\Empty\Events\ItemHappened;
use Tests\Fixtures\EventGroups\ForeignBase\Events\ForeignRecordRecorded;
use Tests\Fixtures\EventGroups\Membership\Events\GroupMemberAdded;
use Tests\Fixtures\EventGroups\Membership\Events\MembershipEvent;
use Tests\Fixtures\EventGroups\Membership\Events\RecordAddedWithoutBase;
use Tests\Fixtures\EventGroups\Membership\Events\WrongBaseAttached;
use Tests\Fixtures\EventGroups\Membership\Listeners\RecordEvent;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Judges how events form groups: each implements the one base event of its domain, or of its subject in Core; every
 * group interface has events and declares what they all carry; events whose names share a stem share a group; a
 * listener receives only what its type names.
 *
 * @extends ArchitectureValidator<array{type: string, class: string, folder: string}>
 */
final readonly class EventGroupValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

            if (! self::isEvent($class)) {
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

        foreach ($this->baseFolders() as $folder) {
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
            ...$this->baseFolders(),
        ];
    }

    /**
     * The folders that must hold exactly one base: the given ones, or each domain's Events folder.
     *
     * @return list<string>
     */
    private function baseFolders(): array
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
     * @param  class-string<BusMessage>  $event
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
     * @param  class-string<BusMessage>  $event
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
     * @param  class-string<BusMessage>  $event
     * @return list<class-string>
     */
    private static function basesOf(string $event): array
    {
        $typeNames = array_filter(
            ParsedFile::reflectionOf($event)->typeNames(),
            fn (string $type) => $type !== BusMessage::class
                && ParsedFile::reflectionOf($type)->isInterface()
                && self::isEvent($type)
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

    /**
     * Whether the type is an event or a group of events: a bus message that is no command.
     *
     * @param  class-string  $type
     */
    private static function isEvent(string $type): bool
    {
        $reflection = ParsedFile::reflectionOf($type);

        return $reflection->isSubclassOf(BusMessage::class) && ! $reflection->isSubclassOf(Command::class);
    }

    private static function isContract(string $path): bool
    {
        return str_contains($path, '/Contracts/');
    }

    // ----------[ Tests ]----------

    /**
     * Every event extends the one base event of its domain, or of its subject in Core, and smaller groups are interfaces
     * events join, so a listener typed on a base or a group receives every event of it and no list of events is kept.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            public function test_each_fault_of_a_group_is_pointed_out(): void
            {
                $root = base_path('tests/Deprecated/Fixtures/EventGroups');
                $folders = ["{$root}/Membership/Events", "{$root}/ForeignBase/Events", "{$root}/Empty/Events"];
                $groups = new EventGroupValidator($folders, $folders);
                $facts = ArchitectureTester::findingsByFile($groups, [$root]);
                $events = $groups->eventsIn($facts);
                $contracts = $groups->groupsIn($facts);

                $actual = self::named($groups->baseFaults($events), $events);
                $expected = [RecordAddedWithoutBase::class, WrongBaseAttached::class, ItemHappened::class];
                sort($actual);
                sort($expected);
                $this->assertSame($expected, $actual);
                $this->assertCount(2, $groups->domainBaseFaults($facts));
                $this->assertSame([LonelyGroup::class], self::named($groups->emptyGroupFaults($events, $contracts), [LonelyGroup::class]));
                $this->assertSame([GroupMemberAdded::class], self::named($groups->stemFaults($events, $contracts), [GroupMemberAdded::class]));
                $this->assertSame([MembershipEvent::class.':'], self::locationsOf($groups->sharedPropertyFaults($events, $contracts)));
                $named = self::named(EventGroupValidator::wiringFaults([ForeignRecordRecorded::class => [RecordEvent::class.'@handle']]), [ForeignRecordRecorded::class]);
                $this->assertSame(
                    [ForeignRecordRecorded::class],
                    $named,
                );
            }

            /**
             * The classes among those given that a fault names, in the order given.
             *
             * @param  list<string>  $faults
             * @param  list<string>  $classes
             * @return list<string>
             */
            private static function named(array $faults, array $classes): array
            {
                return array_values(array_filter(
                    $classes,
                    fn (string $class) => array_any($faults, fn (string $fault) => preg_match(self::wholeName($class), $fault) === 1),
                ));
            }

            /**
             * A pattern that finds the class name as a whole name, not as the start of a longer one.
             */
            private static function wholeName(string $class): string
            {
                return '/'.preg_quote($class, '/').'(?![\\w\\\\])/';
            }

            /**
             * Each event with the listeners the app wires to it, written as Class@method, of the listener classes only.
             *
             * @return array<string, list<string>>
             */
            private static function wiring(): array
            {
                $wiring = [];

                foreach (app(Dispatcher::class)->getRawListeners() as $event => $listeners) {
                    preg_match_all('/([A-Za-z\\\\]+\\\\Listeners\\\\\w+)@(\w+)/', stripslashes((string) json_encode($listeners)), $found);
                    $wiring[$event] = array_values(array_unique($found[0]));
                }

                return array_filter($wiring);
            }
        };
    }
}
