<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Support\FailedJobPayload;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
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

    public function __construct(private FailedJobProviderInterface $failed) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $since = CarbonImmutable::now()->subHour();

        $recent = collect(self::jobsAmong($this->failed->all()))
            ->filter(static fn (stdClass $job): bool => CarbonImmutable::parse($job->failed_at)->isAfter($since));

        $causes = $recent->groupBy(self::nameOf(...))
            ->sortByDesc->count()
            ->take(self::NAMED_LIMIT)
            ->map(self::causeOf(...))
            ->values()
            ->all();

        return new Some(new HealthReading(HealthMeasure::FailedJobs, $recent->count(), self::LIMIT, $causes));
    }

    /**
     * The failed jobs as plain values, whatever class the list gives them.
     *
     * @param  array<int, object>  $jobs
     * @return list<stdClass>
     */
    private static function jobsAmong(array $jobs): array
    {
        return array_map(static fn (object $job): stdClass => (object) (array) $job, array_values($jobs));
    }

    /**
     * The class of the job without its namespace.
     */
    private static function nameOf(stdClass $job): string
    {
        $payload = FailedJobPayload::from(json_decode((string) $job->payload, true));

        return class_basename($payload->displayName->getOrElse((string) $job->queue));
    }

    /**
     * The failures of one class of job, with the class of the newest failure and its queue.
     *
     * @param  Collection<int, stdClass>  $jobs
     * @return HealthCauseData
     */
    private static function causeOf(Collection $jobs): HealthCauseData
    {
        $newest = $jobs->sortByDesc('failed_at')->firstOrFail();
        $name = self::nameOf($newest);
        $count = (string) $jobs->count();
        $href = new Some(route('settings.system-log'));

        preg_match('/^[\w\\\\]+/', (string) $newest->exception, $found);

        return HealthCauseData::of($name, $count, [
            __('core.engine.health.fact.error') => Option::fromArraysValue($found, 0)->map(class_basename(...)),
            __('core.engine.health.fact.queue') => (string) $newest->queue,
        ], $href);
    }
}
