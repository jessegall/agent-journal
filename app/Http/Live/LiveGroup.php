<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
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
     * name at the record the event happened in.
     *
     * @param  object  $event
     * @return list<string>
     */
    public static function broadcastNamesOf(object $event): array
    {
        $names = [];

        foreach (self::groupsOf($event) as $group) {
            $names[] = self::nameOfGroup($group);

            foreach ($group->findAttribute(PlacedIn::class) as $placedIn) {
                foreach ($placedIn->placeOf($event) as $place) {
                    $names[] = self::nameAt($group->name(), $place);
                }
            }
        }

        return $names;
    }

    /**
     * The name a page about the record listens for to get the group: its name at the record for a group placed in
     * records, else its name.
     *
     * @param  class-string  $group
     * @param  RecordReference  $place
     * @return string
     */
    public static function listenedNameAt(string $group, RecordReference $place): string
    {
        $isPlaced = Reflector::of($group)->findAttribute(PlacedIn::class)->isDefined();

        if ($isPlaced) {
            return self::nameAt($group, $place);
        }

        return self::nameOf($group);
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
