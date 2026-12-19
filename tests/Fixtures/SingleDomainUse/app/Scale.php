<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleDomainUse\App;

/**
 * A class the framework reaches on its own.
 */
final class Scale
{
    public function __construct(public Weighable $weighable) {}
}
