<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Commands;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Metrics\Commands\CorrectMetricPoint\CorrectMetricPointCommand;
use Domain\Metrics\Mcp\Tools\StoreMetricTool;
use Domain\Metrics\Models\MetricPointChange;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CorrectMetricPointCommand::class)]
final class CorrectMetricPointTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsMetrics;

    public function test_a_correction_keeps_what_the_number_was_and_a_stale_one_is_refused(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'value' => 143258, 'labels' => ['update' => 46]]);

        $metric = $this->metric('Queries');
        $point = $this->pointsOf($metric)->sole();
        $call = ['metric' => 'Queries', 'replace' => $point->id, 'version' => 1, 'value' => 140258];

        $this->store($call);

        $corrected = $this->pointsOf($metric)->sole();

        $this->assertSame(['140258.000000', 2, 46], [$corrected->value, $corrected->version, $corrected->labels['update']]);
        $this->assertSame('143258.000000', MetricPointChange::queryUnder($metric->newQuery())->sole()->value);

        JournalServer::tool(StoreMetricTool::class, [...$call, 'value' => 1])
            ->assertHasErrors([__('metrics.prompts.refused.stale', [
                'point' => $point->id,
                'value' => '140258',
                'version' => 2,
            ])]);
    }

    public function test_a_number_does_not_move_to_a_place_where_another_stands(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'points' => [
            ['value' => 1, 'at' => '2026-12-01T00:00:00Z', 'labels' => ['update' => 45]],
            ['value' => 2, 'at' => '2026-12-01T00:00:00Z', 'labels' => ['update' => 46]],
        ]]);

        [$first, $second] = $this->pointsOf($this->metric('Queries'))->sortBy('value')->values()->all();

        JournalServer::tool(StoreMetricTool::class, [
            'metric' => 'Queries',
            'replace' => $second->id,
            'version' => 1,
            'value' => 2,
            'labels' => ['update' => 45],
        ])->assertHasErrors([__('metrics.prompts.refused.place_occupied', ['point' => $first->id])]);
    }

    public function test_its_owner_the_agents_above_and_below_it_and_users_may_correct_it(): void
    {
        $this->assertPassedDown(StoreMetricTool::class, function (): array {
            $this->workInProject(uniqid('Shop '));

            $name = 'Visitors '.uniqid();

            $this->store(['metric' => $name, 'value' => 98]);

            $metric = $this->metric($name);
            $point = $this->pointsOf($metric)->sole();

            return ['metric' => "metric:{$metric->id}", 'replace' => $point->id, 'version' => 1, 'value' => 99];
        });
    }
}
