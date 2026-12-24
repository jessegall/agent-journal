<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Illuminate\Support\Fluent;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ContainerUsageData extends JournalData
{
    /**
     * @param  Option<float>  $cpuPercent
     * @param  int  $memoryBytes
     * @param  int  $memoryLimitBytes
     */
    public function __construct(
        public readonly Option $cpuPercent,
        public readonly int $memoryBytes,
        public readonly int $memoryLimitBytes,
    ) {}

    /**
     * The container's memory and CPU use as Docker reports it.
     *
     * @param  Fluent<string, mixed>  $report
     * @return self
     */
    public static function fromReport(Fluent $report): self
    {
        $cached = $report->integer(
            'memory_stats.stats.inactive_file',
            $report->integer('memory_stats.stats.total_inactive_file'),
        );
        $used = max(0, $report->integer('memory_stats.usage') - $cached);

        return self::from([
            'cpuPercent' => Option::fromValue($report)->filter(self::canMeasureCpu(...))->map(self::cpuPercentOf(...)),
            'memoryBytes' => $used,
            'memoryLimitBytes' => $report->integer('memory_stats.limit'),
        ]);
    }

    /**
     * Whether the report holds enough to measure CPU use.
     *
     * @param  Fluent<string, mixed>  $report
     * @return bool
     */
    private static function canMeasureCpu(Fluent $report): bool
    {
        $hasPreviousReport = $report->integer('precpu_stats.system_cpu_usage') > 0;

        return $hasPreviousReport && self::systemTimeOf($report) > 0 && self::coresOf($report) > 0;
    }

    /**
     * The share of CPU the container used since the last report.
     *
     * @param  Fluent<string, mixed>  $report
     * @return float
     */
    private static function cpuPercentOf(Fluent $report): float
    {
        $used = $report->integer('cpu_stats.cpu_usage.total_usage')
            - $report->integer('precpu_stats.cpu_usage.total_usage');

        return max(0, $used) / self::systemTimeOf($report) * self::coresOf($report) * 100;
    }

    /**
     * The CPU time of the whole system since the last report.
     *
     * @param  Fluent<string, mixed>  $report
     * @return int
     */
    private static function systemTimeOf(Fluent $report): int
    {
        return $report->integer('cpu_stats.system_cpu_usage') - $report->integer('precpu_stats.system_cpu_usage');
    }

    /**
     * The number of cores the container may use.
     *
     * @param  Fluent<string, mixed>  $report
     * @return int
     */
    private static function coresOf(Fluent $report): int
    {
        return $report->integer('cpu_stats.online_cpus', count($report->array('cpu_stats.cpu_usage.percpu_usage')));
    }
}
