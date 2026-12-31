<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Mcp;

use App\Engine\Options\None;
use App\Mcp\JournalServer;
use Domain\Metrics\Mcp\Tools\StoreMetricTool;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(StoreMetricTool::class)]
final class StoreMetricToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsMetrics;

    /**
     * The queries saving numbers takes; it does not grow with the numbers sent.
     */
    private const int MOST_QUERIES = 20;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->workInProject();
    }

    public function test_a_name_and_a_number_are_enough(): void
    {
        $this->store(['metric' => 'Visitors', 'value' => 98]);

        $metric = $this->metric('Visitors');
        $point = $this->pointsOf($metric)->sole();

        $this->assertTrue($point->is_entry_time);
        $this->assertFalse($point->is_fed);
        $this->assertSame('98.000000', $point->value);
        $this->assertTrue($metric->project_id->isDefined());
    }

    public function test_the_playbacks_of_updates_44_to_46_in_two_variants(): void
    {
        $this->store(['metric' => 'Queries', 'unit' => 'queries', 'value' => 139766, 'labels' => ['update' => 44, 'variant' => 'plain']]);

        $this->store(['metric' => 'queries', 'points' => [
            ['value' => 141514, 'labels' => ['update' => 45, 'variant' => 'plain']],
            ['value' => 143258, 'labels' => ['update' => '46', 'variant' => 'plain']],
            ['value' => 224769, 'labels' => ['update' => 46, 'variant' => 'with starts']],
        ]]);

        $metric = $this->metric('Queries');
        $points = $this->pointsOf($metric);

        $this->assertSame(
            ['139766.000000', '141514.000000', '143258.000000', '224769.000000'],
            $points->pluck('value')->all(),
        );
        $this->assertSame(46, $points[2]->labels['update']);
        $this->assertSame(1, Metric::query()->count());
    }

    public function test_the_same_number_twice_is_saved_once(): void
    {
        $call = ['metric' => 'Orders', 'value' => 98, 'at' => '2026-12-01T00:00:00+01:00'];

        $this->store($call);

        JournalServer::tool(StoreMetricTool::class, $call)
            ->assertHasNoErrors()
            ->assertSee(__('metrics.prompts.already_saved'));

        $this->assertCount(1, $this->pointsOf($this->metric('Orders')));
    }

    public function test_one_other_value_at_a_taken_place_saves_nothing_of_the_call(): void
    {
        $this->store(['metric' => 'Orders', 'value' => 98, 'at' => '2026-12-01T00:00:00+01:00']);

        $point = $this->pointsOf($this->metric('Orders'))->sole();

        JournalServer::tool(StoreMetricTool::class, ['metric' => 'Orders', 'points' => [
            ['value' => 104, 'at' => '2026-12-02T00:00:00+01:00'],
            ['value' => 99, 'at' => '2026-12-01T00:00:00+01:00'],
        ]])->assertHasErrors([__('metrics.prompts.refused.place_taken', [
            'place' => __('metrics.prompts.place', ['number' => 2]),
            'value' => '98',
            'point' => $point->id,
            'version' => 1,
        ])]);

        $this->assertCount(1, $this->pointsOf($this->metric('Orders')));
    }

    public function test_a_bad_point_in_a_batch_leaves_not_even_the_name(): void
    {
        $points = array_fill(0, 100, ['value' => 1]);

        foreach ($points as $index => $point) {
            $points[$index]['labels'] = ['row' => $index];
        }

        $points[72]['value'] = 0.1234567;

        JournalServer::tool(StoreMetricTool::class, ['metric' => 'Orders', 'points' => $points])
            ->assertHasErrors([__('metrics.prompts.refused.bad_value', [
                'place' => __('metrics.prompts.place', ['number' => 73]),
            ])]);

        $this->assertSame(0, Metric::query()->count());
    }

    public function test_a_hundred_numbers_take_no_more_queries_than_one(): void
    {
        $this->store(['metric' => 'Orders', 'value' => 1, 'labels' => ['row' => 0]]);

        $one = $this->questionsOf(fn () => $this->store(['metric' => 'Orders', 'value' => 1, 'labels' => ['row' => 1]]));
        $points = array_map(static fn (int $row): array => ['value' => $row, 'labels' => ['row' => $row]], range(2, 101));
        $hundred = $this->questionsOf(fn () => $this->store(['metric' => 'Orders', 'points' => $points]));

        $this->assertCount(count($one), $hundred);
        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($hundred));
        $this->assertCount(102, $this->pointsOf($this->metric('Orders')));
    }

    public function test_a_name_close_to_one_that_exists_is_offered(): void
    {
        $this->store(['metric' => 'Queries', 'value' => 1]);

        JournalServer::tool(StoreMetricTool::class, ['metric' => 'query count', 'value' => 2])
            ->assertHasErrors([__('metrics.prompts.refused.close_name', ['name' => 'Queries'])]);

        $this->store(['metric' => 'query count', 'value' => 2, 'isNew' => true]);

        $this->assertSame(2, Metric::query()->count());
    }

    public function test_two_projects_keep_the_same_name_apart(): void
    {
        $this->store(['metric' => 'Visitors', 'value' => 98]);

        $this->workInProject('Blog');
        $this->store(['metric' => 'Visitors', 'value' => 12]);

        $this->workIn(new None());
        $this->store(['metric' => 'Visitors', 'value' => 3]);

        $this->assertSame(3, Metric::query()->count());
    }

    public function test_each_refusal_says_what_to_send(): void
    {
        $refused = [
            'value_missing' => [['metric' => 'Orders'], []],
            'bad_at' => [['metric' => 'Orders', 'value' => 1, 'at' => '2026-12-01'], ['place' => $this->firstPlace()]],
            'future_at' => [['metric' => 'Orders', 'value' => 1, 'at' => '2999-01-01T00:00:00Z'], ['place' => $this->firstPlace()]],
            'bad_label' => [['metric' => 'Orders', 'value' => 1, 'labels' => ['by' => 'ada@example.com']], [
                'place' => $this->firstPlace(),
                'label' => 'by',
            ]],
        ];

        foreach ($refused as $key => [$arguments, $values]) {
            JournalServer::tool(StoreMetricTool::class, $arguments)
                ->assertHasErrors([__("metrics.prompts.refused.{$key}", $values)]);
        }

        JournalServer::tool(StoreMetricTool::class, ['value' => 1])->assertHasErrors();
        JournalServer::tool(StoreMetricTool::class, ['metric' => 'Orders', 'values' => 1])->assertHasErrors();

        $this->assertSame(0, Metric::query()->count());
    }

    private function firstPlace(): string
    {
        return __('metrics.prompts.place', ['number' => 1]);
    }
}
