<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\WholeTree;

/**
 * Builds the latest test result alone.
 */
final class LatestTestResolver
{
    public function resolve(): TestSummaryData
    {
        return new TestSummaryData('passed', 'now');
    }
}
