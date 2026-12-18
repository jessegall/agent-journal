<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SequenceNumbers;

use App\Engine\Domains\NumberAllocator;
use Illuminate\Database\Eloquent\Model;

/**
 * A model that writes its number in its name before it is saved, so the tool leaves the number for a hand fix.
 */
final class Clock extends Model
{
    public static function create(): self
    {
        $clock = new self();

        $clock->number = NumberAllocator::of(self::class)->next();
        $clock->name = "Clock {$clock->number}";

        $clock->save();

        return $clock;
    }
}
