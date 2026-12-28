<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Override;
use stdClass;

/**
 * Reads how many jobs failed in the last hour, by the class of the job. What a job held and the text of its failure never
 * leave the list of failed jobs, as both may name something private.
 */
final readonly class FailedJobGauge implements HealthGauge
{
    /**
     * How many jobs may fail in an hour.
     */
    private const int LIMIT = 5;

    /**
     * How many jobs a reading names.
     */
    private const int NAMED_LIMIT = 3;

    /**
     * Of how many jobs the class is read, the newest first: with more failures the names go by these alone.
     */
    private const int SAMPLE_LIMIT = 100;

    public function __construct(
        private ConnectionInterface $database,
        #[Config('queue.failed.table')]
        private string $table,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $count = $this->recent()->count();
        $causes = $count === 0 ? [] : $this->causes();

        return new Some(new HealthReading(HealthMeasure::FailedJobs, $count, self::LIMIT, $causes));
    }

    /**
     * The jobs that failed in the last hour.
     */
    private function recent(): Builder
    {
        return $this->database->table($this->table)->where('failed_at', '>', CarbonImmutable::now()->subHour());
    }

    /**
     * The classes of job that failed most, each with how often it did.
     *
     * @return list<HealthCauseData>
     */
    private function causes(): array
    {
        $jobs = $this->recent()
            ->latest('id')
            ->limit(self::SAMPLE_LIMIT)
            ->select(['payload', 'queue'])
            ->selectRaw('left(exception, 255) as exception')
            ->get();

        return $jobs->groupBy(self::classOf(...))
            ->sortByDesc(static fn (Collection $ofClass): int => $ofClass->count())
            ->take(self::NAMED_LIMIT)
            ->map($this->causeOf(...))
            ->values()
            ->all();
    }

    /**
     * The class of the job, or its queue when the job names none.
     */
    private static function classOf(stdClass $job): string
    {
        $payload = json_decode($job->payload, true);

        return $payload['displayName'] ?? $job->queue;
    }

    /**
     * The failures of one class of job, with the class of the newest failure and its queue.
     *
     * @param  Collection<int, stdClass>  $jobs  the newest first
     * @param  string  $class
     * @return HealthCauseData
     */
    private function causeOf(Collection $jobs, string $class): HealthCauseData
    {
        $newest = $jobs->firstOrFail();
        $href = new Some(route('settings.system-log'));

        preg_match('/^[\w\\\\]+/', $newest->exception, $found);

        return HealthCauseData::of(class_basename($class), (string) $jobs->count(), [
            __('core.engine.health.fact.error') => Option::fromArraysValue($found, 0)->map(class_basename(...)),
            __('core.engine.health.fact.queue') => $newest->queue,
        ], $href);
    }
}
