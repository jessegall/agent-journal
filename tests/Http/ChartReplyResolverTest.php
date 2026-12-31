<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\AppContext\Resolvers\ChartReplyResolver;
use App\Http\Charts\ChartStatus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChartReplyResolver::class)]
final class ChartReplyResolverTest extends EngineTestCase
{
    public function test_a_line_no_source_reads_says_the_numbers_are_off_and_a_gone_metric_says_so(): void
    {
        $this->actor();

        $sources = ['other: other:01mb4000000000000000000001', 'metric: metric:01mb4000000000000000000001'];
        $address = '/metrics?'.http_build_query(['chartSources' => $sources]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('chartReply', fn (AssertableInertia $reload) => $reload
                ->where('chartReply.charts.0.status', ChartStatus::Gone->value)
                ->where('chartReply.charts.1.status', ChartStatus::Off->value)));
    }
}
