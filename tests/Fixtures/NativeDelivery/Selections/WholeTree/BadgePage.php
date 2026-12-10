<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\WholeTree;

use App\Http\Attributes\DataResolver;
use Inertia\OptionalProp;

/**
 * A script editor whose progress badge reads one summary: the whole test panel, or the latest result alone.
 */
final class BadgePage
{
    public const string COMPONENT = 'TestsBadge';

    public function __construct(
        #[DataResolver(TestPanelResolver::class)]
        public readonly OptionalProp|TestPanelData $tests,
        #[DataResolver(LatestTestResolver::class)]
        public readonly OptionalProp|TestSummaryData $latestTest,
    ) {}
}
