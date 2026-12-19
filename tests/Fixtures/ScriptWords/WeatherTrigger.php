<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Actors\Contracts\Actor;
use Domain\Scripts\Contracts\ScriptTrigger;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A trigger whose values hold one without its Help and one of a type a script cannot read.
 */
final readonly class WeatherTrigger implements ScriptTrigger
{
    public static function key(): string
    {
        return 'WeatherChanged';
    }

    public static function domain(): string
    {
        return GardenDomain::class;
    }

    public function source(): string
    {
        return ShoutNode::class;
    }

    public function recipients(): array
    {
        return [];
    }

    public function values(): string
    {
        return WeatherValues::class;
    }

    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return None::create();
    }
}
