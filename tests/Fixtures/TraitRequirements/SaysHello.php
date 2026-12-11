<?php

declare(strict_types=1);

namespace Tests\Fixtures\TraitRequirements;

use App\Deprecated\Domains\Bootstrap\Attributes\Rules\RequiresInterface;

/**
 * A trait that needs its class to implement Greet.
 */
#[RequiresInterface(Greet::class)]
trait SaysHello
{
    public function hello(): string
    {
        return 'Hello';
    }
}
