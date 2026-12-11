<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\WholeTree;

use Spatie\LaravelData\Data;

/**
 * The latest test result alone.
 */
final class TestSummaryData extends Data
{
    public function __construct(
        public readonly string $status,
        public readonly string $finishedAt,
    ) {}
}
