<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Bus\EventGroup;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\RecordScoped;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;

/**
 * The name a live prop and a broadcast share for an event group: the group interface's short name, such as NoteEvent,
 * and for a group placed in records also that name at the record, the group's name and the record's reference joined
 * by an at sign.
 */
final readonly class LiveGroup
{
    /**
     * What stands between a group's name and the record it happened in.
     */
    private const string PLACE_SEPARATOR = '@';

    /**
     * The name of the group an interface stands for.
     *
     * @param  class-string  $group
     * @return string
     */
    public static function nameOf(string $group): string
    {
        $qualified = '\\'.$group;
        $lastSegment = (string) strrchr($qualified, '\\');

        return substr($lastSegment, 1);
    }

    /**
     * The names of the groups an event belongs to: each interface it implements that extends BusMessage directly.
     *
     * @param  object  $event
     * @return list<string>
     */
    public static function namesOf(object $event): array
    {
        return array_map(self::nameOfGroup(...), self::groupsOf($event));
    }

    /**
     * The names an event is broadcast as: the name of each of its groups, and for a group placed in a record also its
     * name at the record the event happened in. A group scoped to its records has just those last names.
     *
     * @param  object  $event
     * @return list<string>
     */
    public static function broadcastNamesOf(object $event): array
    {
        $names = [];

        foreach (self::groupsOf($event) as $group) {
            if (! self::isRecordScoped($group->name())) {
                $names[] = self::nameOfGroup($group);
            }

            foreach ($group->attributes(PlacedIn::class) as $placedIn) {
                foreach ($placedIn->recordsOf($event) as $record) {
                    $names[] = self::nameAt($group->name(), $record);
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * The name a page listens for to get the group wherever its events happen.
     *
     * @param  class-string  $group
     * @return string
     */
    public static function listenedNameOf(string $group): string
    {
        self::assertGroup($group);

        if (self::isRecordScoped($group)) {
            throw RecordScopedGroup::listenedToAsAWhole(self::nameOf($group));
        }

        return self::nameOf($group);
    }

    /**
     * The name a page about the record listens for to get the group: its name at the record for a group placed in
     * records of that type, else its name.
     *
     * @param  class-string  $group
     * @param  RecordReference  $place
     * @return string
     */
    public static function listenedNameAt(string $group, RecordReference $place): string
    {
        self::assertGroup($group);

        if (self::isPlacedIn($group, $place)) {
            return self::nameAt($group, $place);
        }

        return self::listenedNameOf($group);
    }

    /**
     * The names a page about several records listens for to get the groups as they happen in those records: each group
     * at every record it can happen in, or its name alone for a group placed in no record.
     *
     * @param  list<class-string>  $groups
     * @param  list<RecordReference>  $records
     * @return list<string>
     */
    public static function listenedNamesAt(array $groups, array $records): array
    {
        $names = [];

        foreach ($groups as $group) {
            self::assertGroup($group);

            if (! self::isPlaced($group)) {
                $names[] = self::nameOf($group);

                continue;
            }

            foreach ($records as $record) {
                if (self::isPlacedIn($group, $record)) {
                    $names[] = self::nameAt($group, $record);
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Refuses to listen for a class that is no group, such as an event itself: only the interfaces of an event are sent.
     *
     * @param  class-string  $group
     */
    private static function assertGroup(string $group): void
    {
        $isInterface = interface_exists($group);
        $extendsBusMessage = is_subclass_of($group, BusMessage::class);

        if (! EventGroup::isSent($isInterface, $extendsBusMessage)) {
            throw UnsentGroup::listenedTo(self::nameOf($group));
        }
    }

    /**
     * Whether the group is broadcast only at the records its events happen in.
     *
     * @param  class-string  $group
     * @return bool
     */
    private static function isRecordScoped(string $group): bool
    {
        return [...Reflector::of($group)->attributes(RecordScoped::class)] !== [];
    }

    /**
     * Whether the events of the group happen in records.
     *
     * @param  class-string  $group
     * @return bool
     */
    private static function isPlaced(string $group): bool
    {
        return [...Reflector::of($group)->attributes(PlacedIn::class)] !== [];
    }

    /**
     * Whether the events of the group happen in records such as this one.
     *
     * @param  class-string  $group
     * @param  RecordReference  $record
     * @return bool
     */
    private static function isPlacedIn(string $group, RecordReference $record): bool
    {
        $attributes = [...Reflector::of($group)->attributes(PlacedIn::class)];

        return array_any($attributes, static fn (PlacedIn $placedIn): bool => $placedIn->canHold($record));
    }

    /**
     * The name of the group at the record.
     *
     * @param  class-string  $group
     * @param  RecordReference  $place
     * @return string
     */
    private static function nameAt(string $group, RecordReference $place): string
    {
        return self::nameOf($group).self::PLACE_SEPARATOR.$place->toText();
    }

    /**
     * The name of a group by its reflection.
     *
     * @param  Reflector<object>  $group
     * @return string
     */
    private static function nameOfGroup(Reflector $group): string
    {
        return self::nameOf($group->name());
    }

    /**
     * The groups an event belongs to: each interface it implements that extends BusMessage directly.
     *
     * @param  object  $event
     * @return list<Reflector<object>>
     */
    private static function groupsOf(object $event): array
    {
        $groups = [];

        foreach (Reflector::of($event)->interfaces() as $interface) {
            $isGroup = $interface->implements(BusMessage::class) && $interface->name() !== BusMessage::class;
            $isLeftOut = $event instanceof ChoosesItsGroups && ! $event->isInGroup($interface->name());

            if ($isGroup && ! $isLeftOut) {
                $groups[] = $interface;
            }
        }

        return $groups;
    }
}
