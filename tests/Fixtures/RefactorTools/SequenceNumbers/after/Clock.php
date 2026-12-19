<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SequenceNumbers;

use Illuminate\Database\Eloquent\Model;

/**
 * A model that writes its number in its name before it is saved, so the tool leaves the number for a hand fix.
 */
final class Clock extends Model
{
    public static function create(): self
    {
        $clock = new self();

        $clock->number = (int) self::query()->max('number') + 1;
        $clock->name = "Clock {$clock->number}";

        $clock->save();

        return $clock;
    }
}
