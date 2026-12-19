<?php

declare(strict_types=1);

namespace Tests\Fixtures\NullableTypes;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;

final class NewShelfData extends CommandData
{
    /**
     * @param  Option<string>  $room
     */
    public function __construct(public readonly Option $room) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Option<string>|null  $room
     * @return static
     */
    public static function new(string|Option|null $room = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
