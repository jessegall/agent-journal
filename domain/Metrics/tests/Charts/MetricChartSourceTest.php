<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Charts;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Charts\ChartNumbersData;
use App\Http\Charts\ChartNumbersReader;
use App\Http\Charts\ChartStatus;
use Domain\Metrics\Charts\MetricChartSource;
use Domain\Metrics\Commands\CorrectMetricValue\CorrectMetricValueCommand;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MetricChartSource::class)]
final class MetricChartSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsMetrics;

    public function test_a_line_reads_a_column_for_each_value_of_the_split_and_gaps_stay_gaps(): void
    {
        $viewer = $this->actor();
        $id = $this->playback();

        $chart = $this->read($viewer, "metric: metric:{$id} by update, split variant");

        $this->assertSame(ChartStatus::Ready, $chart->status);
        $this->assertSame(
            "| update | plain | with starts |\n| --- | --- | --- |\n| 44 | 139,766 | — |\n| 46 | 143,258 | 224,769 |",
            $chart->table->get(),
        );
    }

    public function test_only_and_the_period_narrow_what_is_read(): void
    {
        $viewer = $this->actor();
        $id = $this->playback();

        $chart = $this->read($viewer, "metric: metric:{$id} by update, only variant=plain");

        $this->assertStringNotContainsString('224,769', $chart->table->get());
    }

    public function test_a_correction_shows_at_the_next_read_and_names_what_to_listen_for(): void
    {
        $viewer = $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'value' => 143258]);

        $metric = $this->metric('Queries');
        $line = "metric: metric:{$metric->id}";
        $point = $this->pointsOf($metric)->sole();

        $this->dispatch(new CorrectMetricValueCommand($metric->id, $point->id, 1, '140258'));

        $chart = $this->read($viewer, $line);

        $this->assertStringContainsString('140,258', $chart->table->get());
        $this->assertCount(1, $chart->events);
        $this->assertStringEndsWith("@metric:{$metric->id}", $chart->events[0]);
        $this->assertTrue($chart->since->isDefined());
    }

    public function test_a_metric_that_is_gone_says_so_and_two_numbers_at_one_place_ask_for_labels(): void
    {
        $viewer = $this->actor();
        $id = $this->playback();

        $gone = $this->read($viewer, 'metric: metric:01mb4000000000000000000001');
        $unsplit = $this->read($viewer, "metric: metric:{$id} by update");

        $this->assertSame(ChartStatus::Gone, $gone->status);
        $this->assertSame(ChartStatus::Labels, $unsplit->status);
    }

    public function test_ten_charts_ask_the_database_as_often_as_one(): void
    {
        $viewer = $this->actor();
        $this->workInProject();
        $lines = [];

        foreach (range(1, 10) as $number) {
            $this->store(['metric' => "Metric {$number}", 'value' => $number]);
            $lines[] = 'metric: metric:'.$this->metric("Metric {$number}")->id;
        }

        $reader = $this->app->make(ChartNumbersReader::class);

        $one = $this->questionsOf(static fn () => $reader->read([$lines[0]], $viewer));
        $ten = $this->questionsOf(static fn () => $reader->read($lines, $viewer));

        $this->assertSame(count($one), count($ten));
        $this->assertCount(1, $this->queriesOn('metric_points', static fn () => $reader->read($lines, $viewer)));
    }

    private function playback(): string
    {
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'points' => [
            ['value' => 139766, 'labels' => ['update' => 44, 'variant' => 'plain']],
            ['value' => 143258, 'labels' => ['update' => 46, 'variant' => 'plain']],
            ['value' => 224769, 'labels' => ['update' => 46, 'variant' => 'with starts']],
        ]]);

        return $this->metric('Queries')->id;
    }

    private function read(Actor $viewer, string $line): ChartNumbersData
    {
        return $this->app->make(ChartNumbersReader::class)->read([$line], $viewer)[0];
    }
}
