<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps how much folders take on the machines of the users, which no container of the journal can see. The terminals there
 * report it once an hour.
 */
#[Scoped]
final readonly class MachineSizeCache
{
    /**
     * Where the sizes of a measure are kept, before its name.
     */
    private const string KEY = 'terminals:machine-sizes:';

    /**
     * The seconds a report counts, so a gone folder drops out after a day.
     */
    private const int KEPT_SECONDS = 86400;

    public function __construct(private SharedValues $values) {}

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
        $report = [
            'bytes' => $bytes,
            'at' => CarbonImmutable::now()->getTimestamp(),
        ];

        // A report at the same moment is made again on what this one left, so neither undoes the other.
        $this->values->change(
            self::KEY.$measure->value,
            self::KEPT_SECONDS,
            static fn (array $reports): array => array_replace($reports, [$name => $report]),
        );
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
     * When the newest report of any of the measures came in; now while there is none.
     */
    public function newestReportAt(HealthMeasure ...$measures): CarbonImmutable
    {
        $times = [];

        foreach ($measures as $measure) {
            $times = [...$times, ...array_column($this->reportsOf($measure), 'at')];
        }

        if ($times === []) {
            return CarbonImmutable::now();
        }

        return CarbonImmutable::createFromTimestamp(max($times));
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
        $reports = $this->values->read(self::KEY.$measure->value);

        return array_filter($reports, static fn (array $report): bool => $report['at'] > $oldest);
    }
}
