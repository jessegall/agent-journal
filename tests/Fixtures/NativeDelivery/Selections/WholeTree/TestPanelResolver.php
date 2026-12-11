<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\WholeTree;

/**
 * Builds the whole test panel: the latest result, the runs and the recorded inputs.
 */
final class TestPanelResolver
{
    public function resolve(): TestPanelData
    {
        return new TestPanelData(new TestSummaryData('passed', 'now'), ['run'], ['input']);
    }
}
