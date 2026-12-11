<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\DecodesAnyJson;

/**
 * The event a script reads as its object event: its public values, by name.
 */
final readonly class EventObject
{
    /**
     * The event's values as the object event.
     *
     * @return array<string, mixed>
     */
    #[DecodesAnyJson]
    public static function of(BusMessage $event): array
    {
        return json_decode(json_encode($event, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }
}
