<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Metrics\Mcp\Tools\ReadMetricTool;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadMetricTool::class)]
final class ReadMetricToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsMetrics;

    /**
     * The queries reading a page takes; it does not grow with the numbers kept.
     */
    private const int MOST_QUERIES = 20;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->workInProject();
    }

    public function test_the_playbacks_come_back_with_a_chart_that_splits_the_variants(): void
    {
        $this->store(['metric' => 'Queries', 'points' => [
            ['value' => 139766, 'labels' => ['update' => 44, 'variant' => 'plain']],
            ['value' => 141514, 'labels' => ['update' => 45, 'variant' => 'plain']],
            ['value' => 143258, 'labels' => ['update' => 46, 'variant' => 'plain']],
            ['value' => 224769, 'labels' => ['update' => 46, 'variant' => 'with starts']],
        ]]);

        $reference = 'metric:'.$this->metric('Queries')->id;
        $chart = "```chart\\nlines: Queries\\nmetric: {$reference} by update, split variant\\n```";

        $this->read(['metric' => 'Queries', 'x' => 'update', 'split' => 'variant'])
            ->assertHasNoErrors()
            ->assertSee($chart)
            ->assertSee('224769');

        $this->read(['metric' => $reference, 'labels' => ['update' => 46, 'variant' => 'plain']])
            ->assertSee('"count":1')
            ->assertSee('143258')
            ->assertDontSee('224769');

        $this->read(['metric' => 'Queries', 'x' => 'build'])->assertHasErrors([
            __('metrics.prompts.refused.unknown_label', ['label' => 'build', 'field' => 'x']),
        ]);
    }

    public function test_the_shop_reads_a_sum_a_mean_and_the_latest_of_a_period(): void
    {
        $this->store(['metric' => 'Orders', 'unit' => 'orders', 'points' => [
            ['value' => 98, 'at' => '2026-12-01T00:00:00+01:00'],
            ['value' => 104, 'at' => '2026-12-02T00:00:00+01:00'],
            ['value' => 106, 'at' => '2026-12-03T00:00:00+01:00'],
        ]]);

        $period = ['from' => '2026-12-01T00:00:00+01:00', 'until' => '2026-12-04T00:00:00+01:00'];

        $this->read(['metric' => 'Orders', 'show' => 'sum', ...$period])->assertSee('"count":3')->assertSee('"sum":308');
        $this->read(['metric' => 'Orders', 'show' => 'mean', ...$period])->assertSee('"mean":102.666667');
        $this->read(['metric' => 'Orders', 'show' => 'last'])->assertSee('"value":106')->assertSee('+01:00');
        $this->read(['metric' => 'Orders', 'show' => 'sum', 'from' => '2026-12-09T00:00:00+01:00'])
            ->assertSee('"count":0')
            ->assertDontSee('"sum"');
    }

    public function test_pages_follow_one_another_until_the_numbers_change(): void
    {
        $this->store(['metric' => 'Orders', 'points' => array_map(
            static fn (int $row): array => ['value' => $row, 'at' => sprintf('2026-12-01T00:%02d:00Z', $row)],
            range(1, 3),
        )]);

        $first = $this->read(['metric' => 'Orders', 'limit' => 2])->assertSee('"more":true');
        $next = $this->answerOf($first)['next'];

        $this->read(['metric' => 'Orders', 'limit' => 2, 'cursor' => $next])
            ->assertSee('"value":1,')
            ->assertSee('"more":false')
            ->assertDontSee('"value":3,');

        $this->store(['metric' => 'Orders', 'value' => 4]);

        $this->read(['metric' => 'Orders', 'limit' => 2, 'cursor' => $next])
            ->assertHasErrors([__('metrics.prompts.refused.cursor_changed')]);
    }

    public function test_a_hundred_numbers_take_no_more_queries_than_one(): void
    {
        $this->store(['metric' => 'Orders', 'value' => 1, 'labels' => ['row' => 0]]);

        $one = $this->questionsOf(fn () => $this->read(['metric' => 'Orders', 'limit' => 100]));

        $this->store(['metric' => 'Orders', 'points' => array_map(
            static fn (int $row): array => ['value' => $row, 'labels' => ['row' => $row]],
            range(1, 99),
        )]);

        $hundred = $this->questionsOf(fn () => $this->read(['metric' => 'Orders', 'limit' => 100]));

        $this->assertCount(count($one), $hundred);
        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($hundred));
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function read(array $arguments): TestResponse
    {
        return JournalServer::tool(ReadMetricTool::class, $arguments);
    }

    /**
     * @return array<string, mixed>
     */
    private function answerOf(TestResponse $response): array
    {
        $property = new \ReflectionProperty($response, 'response');

        return json_decode($property->getValue($response)->toArray()['result']['content'][0]['text'], true);
    }
}
