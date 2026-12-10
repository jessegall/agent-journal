<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeprecatedUse\NotRebuilt;

use Tests\Fixtures\DeprecatedUse\Old\OldThing;

/**
 * Old code that names other old code, outside any rebuilt domain.
 */
final class AlsoUsesOld
{
    public function old(): OldThing
    {
        return new OldThing();
    }
}
