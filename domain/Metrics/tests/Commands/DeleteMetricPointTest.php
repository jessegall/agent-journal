<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Commands;

use Domain\Metrics\Commands\DeleteMetricPoint\DeleteMetricPointCommand;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteMetricPointCommand::class)]
final class DeleteMetricPointTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_a_number_goes_at_the_version_read_and_the_metric_stays(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Visitors', 'value' => 98]);

        $metric = $this->metric('Visitors');
        $point = $this->pointsOf($metric)->sole();

        $this->assertThrows(
            fn () => $this->dispatch(new DeleteMetricPointCommand($metric->id, $point->id, 2)),
            MetricRefused::class,
        );

        $this->dispatch(new DeleteMetricPointCommand($metric->id, $point->id, 1));

        $this->assertCount(0, $this->pointsOf($metric));
        $this->assertDatabaseCount('metrics', 1);
    }
}
