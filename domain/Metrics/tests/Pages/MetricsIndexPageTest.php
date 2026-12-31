<?php

declare(strict_types=1);

namespace Domain\Metrics\Tests\Pages;

use Domain\Metrics\Http\Pages\MetricsIndexPage;
use Domain\Metrics\Tests\Support\SeedsMetrics;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MetricsIndexPage::class)]
final class MetricsIndexPageTest extends EngineTestCase
{
    use SeedsMetrics;

    public function test_an_empty_list_says_how_it_fills(): void
    {
        $this->actor();

        $this->get('/metrics')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.empty.text', __('metrics.empty_notice.text')));
    }

    public function test_each_metric_shows_its_project_unit_and_last_number(): void
    {
        $this->actor();
        $this->workInProject();
        $this->store(['metric' => 'Queries', 'unit' => 'queries', 'value' => 139766]);

        $this->get('/metrics')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', 'Queries')
            ->where('results.items.0.line', str_contains(?, 'Webshop · queries · 139,766 · ')));
    }
}
