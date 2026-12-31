<?php

declare(strict_types=1);

namespace Domain\Metrics;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Metrics\Charts\MetricChartSource;
use Domain\Metrics\Commands\CorrectMetricPoint\CorrectMetricPointCommand;
use Domain\Metrics\Commands\CorrectMetricValue\CorrectMetricValueCommand;
use Domain\Metrics\Commands\DeleteMetric\DeleteMetricCommand;
use Domain\Metrics\Commands\DeleteMetricPoint\DeleteMetricPointCommand;
use Domain\Metrics\Commands\MoveMetricsOfProject\MoveMetricsOfProjectCommand;
use Domain\Metrics\Commands\PruneMetricPoints\PruneMetricPointsCommand;
use Domain\Metrics\Commands\StoreMetricPoints\StoreMetricPointsCommand;
use Domain\Metrics\Http\Pages\MetricShowPage;
use Domain\Metrics\Http\Pages\MetricsIndexPage;
use Domain\Metrics\Listeners\JoinMetricsOfLinkedProject;
use Domain\Metrics\Mcp\Tools\DeleteMetricPointTool;
use Domain\Metrics\Mcp\Tools\ReadMetricTool;
use Domain\Metrics\Mcp\Tools\StoreMetricTool;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Search\MetricSearchSource;
use Domain\Metrics\Support\ProjectMetricMover;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The Metrics domain: numbers kept over time under names, in a project.
 */
#[Registers(
    models: ['metric' => Metric::class],
    commands: [
        StoreMetricPointsCommand::class,
        CorrectMetricPointCommand::class,
        DeleteMetricPointCommand::class,
        CorrectMetricValueCommand::class,
        DeleteMetricCommand::class,
        MoveMetricsOfProjectCommand::class,
        PruneMetricPointsCommand::class,
    ],
    tools: [StoreMetricTool::class, ReadMetricTool::class, DeleteMetricPointTool::class],
    pages: [MetricsIndexPage::class, MetricShowPage::class],
    extensions: [MetricChartSource::class, MetricSearchSource::class, ProjectMetricMover::class, MetricPoint::class],
)]
final readonly class MetricsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('metrics.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('metrics.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class, ProjectsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [ProjectFolderLinked::class => [JoinMetricsOfLinkedProject::class]];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                MetricPoint::KEPT,
                __('metrics.settings.automatic_points_kept.label'),
                __('metrics.settings.automatic_points_kept.description'),
                MetricPoint::KEPT_DEFAULT,
                __('metrics.settings.automatic_points_kept.unit'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'metrics.index',
                __('metrics.navigation.label'),
                Icon::Activity,
                section: NavigationSection::Knowledge,
                position: 26,
                words: [__('metrics.navigation.words')],
            ),
        );
    }
}
