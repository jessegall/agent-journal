<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\WholeTree;

use Spatie\LaravelData\Data;

/**
 * The whole test panel: the latest result, every run and the recorded inputs.
 */
final class TestPanelData extends Data
{
    /**
     * @param  list<string>  $runs
     * @param  list<string>  $inputs
     */
    public function __construct(
        public readonly TestSummaryData $latest,
        public readonly array $runs,
        public readonly array $inputs,
    ) {}
}
