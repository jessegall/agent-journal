<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Pages;

use Domain\Metrics\Http\Pages\MetricShowPage;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MetricShowPage::class)]
final class MetricShowPageTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_a_metric_shows_its_chart_and_its_numbers_newest_first(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'unit' => 'queries', 'points' => [
            ['value' => 139766, 'labels' => ['update' => 44, 'variant' => 'plain']],
            ['value' => 141514, 'labels' => ['update' => 45, 'variant' => 'plain']],
        ]]);

        $metric = $this->metric('Queries');

        $this->get("/metrics/{$metric->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('title', 'Queries')
            ->where('line', str_contains(?, 'queries'))
            ->where('chart', "lines: Queries\nmetric: metric:{$metric->id} by update, split variant")
            ->where('numbers.total', 2)
            ->where('numbers.pages', 1)
            ->has('numbers.rows', 2)
            ->where('numbers.rows.0.labels', str_contains(?, 'plain')));
    }

    public function test_a_typed_number_is_saved_on_the_page_and_says_what_it_was(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'value' => 143258]);

        $metric = $this->metric('Queries');
        $address = $this->get("/metrics/{$metric->id}")->viewData('page')['props']['numbers']['rows'][0]['correctHref'];

        $this->from("/metrics/{$metric->id}")->post($address, ['value' => '140258'])->assertRedirect();

        $this->get("/metrics/{$metric->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('numbers.rows.0.value', '140,258')
            ->where('numbers.rows.0.version', 2)
            ->where('numbers.rows.0.changes.0.was', '143,258'));
    }

    public function test_a_number_and_the_metric_are_deleted_from_the_page(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'points' => [['value' => 1, 'labels' => ['update' => 1]]]]);

        $metric = $this->metric('Queries');
        $props = $this->get("/metrics/{$metric->id}")->viewData('page')['props'];

        $this->from("/metrics/{$metric->id}")->post($props['numbers']['rows'][0]['delete']['href'])->assertRedirect();
        $this->assertDatabaseCount('metric_points', 0);

        $this->from("/metrics/{$metric->id}")->post($props['metric']['delete']['href'])->assertRedirect();
        $this->assertDatabaseCount('metrics', 0);
    }

    public function test_a_metric_that_is_gone_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/metrics/01mb4000000000000000000001')->assertNotFound();
    }
}
