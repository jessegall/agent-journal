<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The name a live prop and a broadcast share for an event group: the group interface's short name, such as InboxEvent.
 */
final readonly class LiveGroup
{
    /**
     * The name of the group an interface stands for.
     *
     * @param  class-string  $group
     */
    public static function nameOf(string $group): string
    {
        return substr(strrchr('\\'.$group, '\\'), 1);
    }

    /**
     * The names of the groups an event belongs to: each interface it implements that extends BusMessage directly.
     *
     * @return list<string>
     */
    public static function namesOf(object $event): array
    {
        $names = [];

        foreach (class_implements($event) as $interface) {
            if (in_array(BusMessage::class, class_implements($interface), true) && $interface !== BusMessage::class) {
                $names[] = self::nameOf($interface);
            }
        }

        return $names;
    }
}
