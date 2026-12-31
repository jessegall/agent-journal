<?php

declare(strict_types=1);

namespace Domain\Metrics\Commands\StoreMetricPoints;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalActorType;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Metrics\Dto\MetricBatch;
use Domain\Metrics\Dto\PointDraft;
use Domain\Metrics\Dto\StoredMetric;
use Domain\Metrics\Dto\StoredPoint;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Models\Metric;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Support\MetricFinder;
use Domain\Metrics\Support\MetricMoment;
use Domain\Metrics\Support\MetricNumber;
use Domain\Metrics\Support\MetricProjectFinder;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Collection;

#[Handles(StoreMetricPointsCommand::class)]
final readonly class StoreMetricPointsHandler extends CommandHandler
{
    public function __construct(
        private MetricFinder $metrics,
        private MetricProjectFinder $projects,
        private JournalActorType $journal,
        private Gate $gate,
    ) {}

    /**
     * Saves the numbers that are not there yet. One that stands at its place already is not written again, and another
     * value there is refused.
     */
    public function handle(StoreMetricPointsCommand $command, Actor $actor): StoredMetric
    {
        $batch = $command->batch;
        $metric = $this->metricOf($batch, $actor);

        $existing = $metric->pointsAt($batch->points)
            ->toBase()
            ->keyBy(static fn (MetricPoint $point): string => $point->place());

        $new = [];

        foreach ($batch->points as $index => $draft) {
            $place = $draft->place();

            foreach (Option::fromValue($existing->get($place)) as $point) {
                $this->assertSameValue($point, $draft, $index);
            }

            if (! $existing->has($place)) {
                $new[$place] = $draft;
            }
        }

        $savedIds = array_combine(array_keys($new), $this->saved($metric, $actor, array_values($new)));

        return new StoredMetric(
            $metric->id,
            $metric->name,
            array_map(static fn (PointDraft $draft): StoredPoint => self::storedPoint($draft, $existing, $savedIds), $batch->points),
            $metric->unit,
        );
    }

    /**
     * The metric of the batch, made when there is none; refused for one the actor may not add to.
     */
    private function metricOf(MetricBatch $batch, Actor $actor): Metric
    {
        if ($this->metrics->isReference($batch->metric)) {
            return $this->allowed($this->metrics->referenced($batch->metric, $batch->project), $batch, $actor);
        }

        $projectId = $this->projects->projectFor($actor, $batch->project);

        foreach ($this->metrics->named($batch->metric, $projectId) as $metric) {
            return $this->allowed($metric, $batch, $actor);
        }

        if (! $batch->isNew) {
            foreach ($this->metrics->closeTo($batch->metric, $projectId) as $close) {
                throw MetricRefused::because('close_name', ['name' => $close->name]);
            }
        }

        return Metric::create($actor, $batch->metric, $projectId, $batch->unit);
    }

    /**
     * The metric, once the actor may add to it and names no other unit.
     */
    private function allowed(Metric $metric, MetricBatch $batch, Actor $actor): Metric
    {
        $this->gate->forUser($actor)->authorize(Authorize::Update, $metric);

        foreach ($batch->unit as $unit) {
            foreach ($metric->unit as $kept) {
                if ($kept !== $unit) {
                    throw MetricRefused::because('other_unit', [
                        'name' => $metric->name,
                        'unit' => $kept,
                    ]);
                }
            }

            if ($metric->unit->isEmpty()) {
                throw MetricRefused::because('no_unit', ['name' => $metric->name]);
            }
        }

        return $metric;
    }

    /**
     * Refuses another value at the place of a saved number.
     */
    private function assertSameValue(MetricPoint $point, PointDraft $draft, int $index): void
    {
        if (MetricNumber::sent($point->value) !== MetricNumber::sent($draft->value)) {
            throw MetricRefused::because('place_taken', [
                'place' => MetricRefused::placePrompt($index + 1),
                'value' => (string) MetricNumber::sent($point->value),
                'point' => $point->id,
                'version' => $point->version,
            ]);
        }
    }

    /**
     * Saves the new numbers and gives their ids; nothing is written for none.
     *
     * @param  Metric  $metric
     * @param  Actor  $actor
     * @param  list<PointDraft>  $drafts
     * @return list<string>
     */
    private function saved(Metric $metric, Actor $actor, array $drafts): array
    {
        if ($drafts === []) {
            return [];
        }

        return $metric->addPoints($actor, $drafts, $this->journal->includes($actor));
    }

    /**
     * What became of one sent number.
     *
     * @param  PointDraft  $draft
     * @param  Collection<string, MetricPoint>  $existing
     * @param  array<string, string>  $savedIds
     * @return StoredPoint
     */
    private static function storedPoint(PointDraft $draft, Collection $existing, array $savedIds): StoredPoint
    {
        $place = $draft->place();

        foreach (Option::fromValue($existing->get($place)) as $point) {
            $at = MetricMoment::sent($point->at->toImmutable(), $point->offset_minutes);

            return new StoredPoint($point->id, $point->value, $at, $point->version, false);
        }

        $at = MetricMoment::sent($draft->at, intdiv($draft->at->getOffset(), 60));

        return new StoredPoint($savedIds[$place], $draft->value, $at, 1, true);
    }
}
