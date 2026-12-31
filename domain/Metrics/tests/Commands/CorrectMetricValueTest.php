<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Commands;

use Domain\Metrics\Commands\CorrectMetricValue\CorrectMetricValueCommand;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CorrectMetricValueCommand::class)]
final class CorrectMetricValueTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_a_typed_number_replaces_the_value_and_keeps_what_it_was(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'value' => 143258]);

        $metric = $this->metric('Queries');
        $point = $this->pointsOf($metric)->sole();

        $this->dispatch(new CorrectMetricValueCommand($metric->id, $point->id, 1, '140,258'));

        $this->assertDatabaseHas('metric_points', ['id' => $point->id, 'value' => '140258.000000', 'version' => 2]);
        $this->assertDatabaseHas('metric_point_changes', ['point_id' => $point->id, 'value' => '143258.000000']);
    }

    public function test_words_that_are_no_number_are_refused_and_nothing_changes(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'value' => 143258]);

        $metric = $this->metric('Queries');
        $point = $this->pointsOf($metric)->sole();

        $this->assertThrows(
            fn () => $this->dispatch(new CorrectMetricValueCommand($metric->id, $point->id, 1, 'many')),
            MetricRefused::class,
        );

        $this->assertDatabaseHas('metric_points', ['id' => $point->id, 'version' => 1]);
    }
}
