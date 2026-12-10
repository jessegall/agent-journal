<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;

/**
 * A Dto used only inside the code, but named as Data.
 */
final class SummaryData extends Dto
{
    public function __construct(public readonly int $count) {}
}
