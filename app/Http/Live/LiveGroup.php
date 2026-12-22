<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Reflection\Reflector;

/**
 * The name a live prop and a broadcast share for an event group: the group interface's short name, such as NoteEvent.
 */
final readonly class LiveGroup
{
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
        $names = [];

        foreach (Reflector::of($event)->interfaces() as $interface) {
            $isGroup = $interface->implements(BusMessage::class) && $interface->name() !== BusMessage::class;
            $isLeftOut = $event instanceof ChoosesItsGroups && ! $event->isInGroup($interface->name());

            if ($isGroup && ! $isLeftOut) {
                $names[] = self::nameOf($interface->name());
            }
        }

        return $names;
    }
}
