<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;

/**
 * A trigger whose values hold one without its Help and one of a type a script cannot read.
 */
#[WordOf(GardenDomain::class, 'WeatherChanged', WeatherValues::class)]
#[TriggeredBy(ShoutNode::class)]
final readonly class WeatherTrigger implements ScriptTrigger
{
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return None::create();
    }
}
