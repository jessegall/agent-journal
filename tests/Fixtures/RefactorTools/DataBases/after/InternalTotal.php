<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBases;

use Spatie\LaravelData\Dto;

/**
 * Used only inside the code, so it needs the Dto base.
 */
final class InternalTotal extends Dto
{
    public function __construct(public readonly int $total) {}
}
