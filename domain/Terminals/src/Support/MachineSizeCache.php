<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Health\Enums\HealthMeasure;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps how much folders take on the machines of the users, which no container of the journal can see. The terminals there
 * report it once an hour.
 */
final readonly class MachineSizeCache
{
    /**
     * Where the sizes of a measure are kept, before its name.
     */
    private const string KEY = 'terminals:machine-sizes:';

    /**
     * The seconds a report counts, so a folder that is gone no longer does after a day.
     */
    private const int KEPT_SECONDS = 86400;

    public function __construct(private Repository $cache) {}

    /**
     * Records what the folder takes now.
     *
     * @param  HealthMeasure  $measure
     * @param  string  $name  whose folder it is, or where it stands
     * @param  int  $bytes
     * @return void
     */
    public function record(HealthMeasure $measure, string $name, int $bytes): void
    {
        $reports = [
            ...$this->reportsOf($measure),
            $name => [
                'bytes' => $bytes,
                'at' => CarbonImmutable::now()->getTimestamp(),
            ],
        ];

        $this->cache->put(self::KEY.$measure->value, $reports, self::KEPT_SECONDS);
    }

    /**
     * What each folder takes, by its name, the largest first.
     *
     * @param  HealthMeasure  $measure
     * @return array<string, int>
     */
    public function allOf(HealthMeasure $measure): array
    {
        $sizes = array_map(static fn (array $report): int => $report['bytes'], $this->reportsOf($measure));

        arsort($sizes);

        return $sizes;
    }

    /**
     * The reports that still count, by the name of the folder.
     *
     * @param  HealthMeasure  $measure
     * @return array<string, array{bytes: int, at: int}>
     */
    private function reportsOf(HealthMeasure $measure): array
    {
        $oldest = CarbonImmutable::now()->getTimestamp() - self::KEPT_SECONDS;
        $reports = $this->cache->get(self::KEY.$measure->value, []);

        return array_filter($reports, static fn (array $report): bool => $report['at'] > $oldest);
    }
}
