<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Lamps;

use App\Engine\Domains\LightRecords;

/**
 * The names of the lamps a find gives.
 */
abstract readonly class LampNames extends LightRecords
{
    public static function ofLit(): self
    {
        return LampNames::ofLit();
    }
}
