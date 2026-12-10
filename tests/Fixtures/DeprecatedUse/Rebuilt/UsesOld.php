<?php

declare(strict_types=1);

namespace Tests\Fixtures\DeprecatedUse\Rebuilt;

use Tests\Fixtures\DeprecatedUse\Old\OldThing;

/**
 * A rebuilt domain's class that names old code.
 */
final class UsesOld
{
    public function old(): OldThing
    {
        return new OldThing();
    }
}
