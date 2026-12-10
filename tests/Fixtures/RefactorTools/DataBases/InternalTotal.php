<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases;

use Spatie\LaravelData\Data;

/**
 * Used only inside the code, so it needs the Dto base.
 */
final class InternalTotal extends Data
{
    public function __construct(public readonly int $total) {}
}
