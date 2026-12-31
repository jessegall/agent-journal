<?php

declare(strict_types=1);

namespace Domain\Metrics\Search;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchSource;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\SearchHit;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Support\MetricKey;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectNames;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Lets an agent find a metric by its name, with its project, owner and unit.
 */
#[ReadsWholeTable('the search looks for words anywhere in a name, which a plain index cannot start at', ['metrics'])]
final readonly class MetricSearchSource implements SearchSource
{
    private const string TYPE = 'metric';

    private const string NAME = 'name';

    public function __construct(
        private RecordOwnerFilter $owners,
        private ActorNameReader $names,
        private ProjectsApi $projects,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return self::TYPE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attributes(): array
    {
        return [self::NAME];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(SearchQuery $query): array
    {
        if (trim($query->words) === '') {
            return [];
        }

        $metrics = Metric::query()->matching($query->words, MetricKey::closeTo($query->words))->limit($query->limit);

        foreach ($query->recordId as $recordId) {
            $metrics->whereKey($recordId);
        }

        foreach ($query->viewer as $viewer) {
            foreach ($query->owner as $owner) {
                $this->owners->limit($metrics, $owner, $viewer->actorId());
            }
        }

        return $this->hitsOf($metrics->get(), $query->words);
    }

    /**
     * @param  Collection<int, Metric>  $metrics
     * @param  string  $words
     * @return list<SearchHit>
     */
    private function hitsOf(Collection $metrics, string $words): array
    {
        $projectIds = $metrics->flatMap(static fn (Metric $metric): array => [...$metric->project_id])->unique()->all();

        $projects = $this->projects->findMany(ProjectFilters::all()->only(array_values($projectIds)), new ProjectNames())
            ->map(static fn (ProjectName $project): string => $project->name);

        $owners = $this->names->namesOfOwners($metrics);
        $hits = [];

        foreach ($metrics as $metric) {
            $line = [];

            foreach ($metric->project_id as $projectId) {
                $line[] = $projects[$projectId] ?? $projectId;
            }

            $line[] = $owners[$metric->actor_id] ?? $metric->actor_id;

            foreach ($metric->unit as $unit) {
                $line[] = $unit;
            }

            $match = new SearchMatch(self::NAME, 1, $metric->name, new None());
            $hit = new SearchHit(new RecordReference(self::TYPE, $metric->id), $metric->name, route('metrics.show', $metric->id));

            $hits[] = $hit->withLine(implode(' · ', $line))->withMatches([$match], self::NAME);
        }

        return $hits;
    }
}
