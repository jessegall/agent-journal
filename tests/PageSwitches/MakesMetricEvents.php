<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Carbon\CarbonImmutable;
use Domain\Metrics\Commands\CorrectMetricValue\CorrectMetricValueCommand;
use Domain\Metrics\Commands\DeleteMetric\DeleteMetricCommand;
use Domain\Metrics\Commands\DeleteMetricPoint\DeleteMetricPointCommand;
use Domain\Metrics\Commands\StoreMetricPoints\StoreMetricPointsCommand;
use Domain\Metrics\Dto\MetricBatch;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Dto\PointDraft;
use Generator;

/**
 * Makes what happens to a metric and its numbers happen.
 */
trait MakesMetricEvents
{
    /**
     * The metric of the page, or a new one, gets a number that is corrected and deleted, and another metric goes.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function metricEvents(PageEvent $event): Generator
    {
        $metric = $event->pageRecord()->getOrCall(fn (): string => "metric:{$this->metric()}");

        yield 'a metric is there';

        // The chart splits by the label of the newest number.
        $labels = MetricLabels::sorted(['branch' => 'main']);
        $point = new PointDraft('41', CarbonImmutable::now()->addMinute(), false, $labels);
        $stored = $this->dispatch(new StoreMetricPointsCommand(new MetricBatch($metric, [$point])));
        $saved = $stored->points[0];

        yield 'a number is saved';

        $this->dispatch(new CorrectMetricValueCommand($stored->metricId, $saved->pointId, $saved->version, '42'));

        yield 'a number is corrected';

        $this->dispatch(new DeleteMetricPointCommand($stored->metricId, $saved->pointId, $saved->version + 1));

        yield 'a number is deleted';

        $this->made++;
        $this->dispatch(new DeleteMetricCommand($this->metric()));

        yield 'another metric is deleted';
    }
}
