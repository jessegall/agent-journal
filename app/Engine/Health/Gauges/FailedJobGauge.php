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
use Override;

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
     * Where a job holds the name of its class.
     */
    private const string CLASS_COLUMN = 'payload->displayName';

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
        $counts = $this->recent()
            ->select(self::CLASS_COLUMN.' as class')
            ->selectRaw('count(*) as failures')
            ->groupBy(self::CLASS_COLUMN)
            ->orderByDesc('failures')
            ->limit(self::NAMED_LIMIT)
            ->pluck('failures', 'class');

        return $counts->map(fn (int $failures, string $class): HealthCauseData => $this->causeOf($class, $failures))
            ->values()
            ->all();
    }

    /**
     * The failures of one class of job, with the class of the newest failure and its queue.
     */
    private function causeOf(string $class, int $failures): HealthCauseData
    {
        $newest = $this->recent()->where(self::CLASS_COLUMN, $class)->latest('id')->firstOrFail(['queue', 'exception']);
        $href = new Some(route('settings.system-log'));

        preg_match('/^[\w\\\\]+/', $newest->exception, $found);

        return HealthCauseData::of(class_basename($class), (string) $failures, [
            __('core.engine.health.fact.error') => Option::fromArraysValue($found, 0)->map(class_basename(...)),
            __('core.engine.health.fact.queue') => $newest->queue,
        ], $href);
    }
}
