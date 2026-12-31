<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Commands;

use Domain\Metrics\Commands\DeleteMetric\DeleteMetricCommand;
use Domain\Metrics\Events\MetricDeleted;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteMetricCommand::class)]
final class DeleteMetricTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_a_metric_goes_with_its_numbers(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Visitors', 'value' => 98]);

        $metric = $this->metric('Visitors');
        $this->recordEvents();

        $this->dispatch(new DeleteMetricCommand($metric->id));

        $this->assertDatabaseCount('metrics', 0);
        $this->assertDatabaseCount('metric_points', 0);
        $this->assertRaised(MetricDeleted::class);
    }
}
