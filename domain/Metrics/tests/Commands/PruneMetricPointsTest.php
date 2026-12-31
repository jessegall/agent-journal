<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Commands;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Pruning\RecordPruner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Mcp\JournalServer;
use Domain\Metrics\Commands\PruneMetricPoints\PruneMetricPointsCommand;
use Domain\Metrics\Mcp\Tools\ReadMetricTool;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PruneMetricPointsCommand::class)]
final class PruneMetricPointsTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_only_the_oldest_of_what_feeds_sent_goes_and_a_sum_across_it_is_refused(): void
    {
        $this->actor();
        $this->workInProject();

        $at = static fn (int $day): string => "2026-12-0{$day}T00:00:00+00:00";

        $current = $this->app->make(CurrentActor::class);

        $current->actingAsJournal(function () use ($at): void {
            foreach ([2, 3, 4] as $day) {
                $this->store(['metric' => 'Orders', 'value' => $day, 'at' => $at($day)]);
            }
        });

        $this->store(['metric' => 'Orders', 'value' => 1, 'at' => $at(1)]);

        $this->dispatch(new UpdateSettingCommand(MetricPoint::KEPT, 2));
        $this->app->make(RecordPruner::class)();

        $this->assertSame(
            ['1.000000', '3.000000', '4.000000'],
            $this->pointsOf($this->metric('Orders'))->pluck('value')->all(),
        );

        JournalServer::tool(ReadMetricTool::class, ['metric' => 'Orders', 'show' => 'sum'])
            ->assertHasErrors([__('metrics.prompts.refused.partial', ['from' => '2026-12-02T00:00:00.001+00:00'])]);

        JournalServer::tool(ReadMetricTool::class, ['metric' => 'Orders', 'show' => 'sum', 'from' => $at(3)])
            ->assertSee('"sum":7');

        JournalServer::tool(ReadMetricTool::class, ['metric' => 'Orders'])->assertSee('partialHistory');
    }
}
