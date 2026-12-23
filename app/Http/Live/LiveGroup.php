<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Records\Attributes\HeardInPlace;
use App\Engine\Records\Attributes\PlacedIn;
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
     * name at the record the event happened in. A group pages hear only in place has just those last names.
     *
     * @param  object  $event
     * @return list<string>
     */
    public static function broadcastNamesOf(object $event): array
    {
        $names = [];

        foreach (self::groupsOf($event) as $group) {
            if (! self::isHeardInPlace($group->name())) {
                $names[] = self::nameOfGroup($group);
            }

            foreach ($group->attributes(PlacedIn::class) as $placedIn) {
                foreach ($placedIn->placesOf($event) as $place) {
                    $names[] = self::nameAt($group->name(), $place);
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
        if (self::isHeardInPlace($group)) {
            throw GroupHeardInPlace::everywhere(self::nameOf($group));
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
        if (self::isPlacedIn($group, $place)) {
            return self::nameAt($group, $place);
        }

        return self::listenedNameOf($group);
    }

    /**
     * The names a page about several records listens for to get the groups as they happen in those records: each group at
     * every record it can happen in, and so none for a group that happens in records of other types; one placed in no
     * record by its name alone.
     *
     * @param  list<class-string>  $groups
     * @param  list<RecordReference>  $places
     * @return list<string>
     */
    public static function listenedNamesAt(array $groups, array $places): array
    {
        $names = [];

        foreach ($groups as $group) {
            if (! self::isPlaced($group)) {
                $names[] = self::nameOf($group);

                continue;
            }

            foreach ($places as $place) {
                if (self::isPlacedIn($group, $place)) {
                    $names[] = self::nameAt($group, $place);
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Whether pages hear the group only at the records its events happen in.
     *
     * @param  class-string  $group
     * @return bool
     */
    private static function isHeardInPlace(string $group): bool
    {
        return [...Reflector::of($group)->attributes(HeardInPlace::class)] !== [];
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
     * @param  RecordReference  $place
     * @return bool
     */
    private static function isPlacedIn(string $group, RecordReference $place): bool
    {
        $places = [...Reflector::of($group)->attributes(PlacedIn::class)];

        return array_any($places, static fn (PlacedIn $placedIn): bool => $placedIn->canHold($place));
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
