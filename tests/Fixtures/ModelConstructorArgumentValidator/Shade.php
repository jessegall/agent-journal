<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelConstructorArgumentValidator;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Model;

final class Shade extends Model
{
    /**
     * @param  Option<string>  $hook
     * @param  Option<Room>  $room
     */
    public static function create(Option $hook, string $maker, Option $room, ShadeData $data): self
    {
        $shade = new self();

        $shade->hook_id = $hook;
        $shade->room_id = $room->map(static fn (Room $found): string => $found->id);

        if ($maker === $shade->owner_id) {
            $shade->save();
        }

        return $shade;
    }
}
