<?php

declare(strict_types=1);

namespace Domain\Metrics\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Filters\ListFilterGroup;
use App\Http\Layouts\ListPageLayout;
use Domain\Metrics\Events\MetricEvent;
use Domain\Metrics\Models\Metric;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\Contracts\ProjectRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every metric by name: the list every metrics page shows. Metrics fill in by themselves, so nothing is made here.
 *
 * @extends ListPageLayout<Metric>
 */
#[ReadsWholeTable('it asks whether there is any metric outside a project', ['metrics'])]
abstract class MetricsPageLayout extends ListPageLayout
{
    /**
     * The value of the address that holds the chosen project.
     */
    private const string PROJECT = 'project';

    /**
     * The value of the filter that leaves nothing out.
     */
    private const string ALL = 'all';

    #[Hidden, FromContainer(ProjectFinder::class)]
    public ProjectFinder $projects;

    /**
     * The heading of the metrics page.
     */
    #[Override]
    final public function title(): string
    {
        return __('metrics.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Metric::query()->withListValues()->byName());
    }

    /**
     * The project the metrics are kept with.
     */
    #[Override]
    final protected function filterGroups(): array
    {
        $choices = [
            self::ALL => __('metrics.filters.all'),
            ...array_column($this->projects->choices(), 'label', 'value'),
        ];

        if (Metric::query()->withoutProject()->exists()) {
            $choices[ProjectRecords::NO_PROJECT] = __('metrics.project.none');
        }

        return [new ListFilterGroup(self::PROJECT, __('metrics.fields.project'), $choices, self::filterByProject(...))];
    }

    /**
     * Keeps the metrics of the chosen project, or those without one.
     *
     * @param  Builder<covariant Model>  $query
     * @param  string  $project
     */
    private static function filterByProject(Builder $query, string $project): void
    {
        match ($project) {
            self::ALL => null,
            ProjectRecords::NO_PROJECT => $query->scopes(['withoutProject']),
            default => $query->scopes(['forProject' => [$project]]),
        };
    }

    /**
     * The notice shown while there are no metrics.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Activity, __('metrics.empty_notice.title'), __('metrics.empty_notice.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('metrics.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function filterReloadSignals(): array
    {
        return [MetricEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function countWords(int $count): string
    {
        return trans_choice('metrics.landing.count', $count);
    }
}
