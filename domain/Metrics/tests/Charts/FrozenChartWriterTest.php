<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Charts;

use App\Http\Charts\FrozenChartWriter;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FrozenChartWriter::class)]
final class FrozenChartWriterTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_a_live_line_becomes_the_numbers_of_the_moment(): void
    {
        $viewer = $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'points' => [['value' => 98, 'labels' => ['update' => 44]]]]);

        $id = $this->metric('Queries')->id;
        $text = "Look:\n\n```chart\nlines: Queries\nmetric: metric:{$id} by update\n```\n";

        $frozen = $this->app->make(FrozenChartWriter::class)->textOf($text, $viewer);

        $this->assertSame(
            "Look:\n\n```chart\nlines: Queries\n| update | Queries |\n| --- | --- |\n| 44 | 98 |\n```\n",
            $frozen,
        );
    }
}
