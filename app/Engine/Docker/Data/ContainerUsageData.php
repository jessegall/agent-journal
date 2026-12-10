<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use Illuminate\Support\Fluent;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ContainerUsageData extends Data
{
    public function __construct(
        public readonly float|null $cpuPercent,
        public readonly int $memoryBytes,
        public readonly int $memoryLimitBytes,
    ) {}

    /**
     * @param  Fluent<string, mixed>  $report
     */
    public static function fromReport(Fluent $report): self
    {
        $cached = $report->integer('memory_stats.stats.inactive_file', $report->integer('memory_stats.stats.total_inactive_file'));
        $used = max(0, $report->integer('memory_stats.usage') - $cached);

        return self::from([
            'cpuPercent' => self::cpuPercentOf($report),
            'memoryBytes' => $used,
            'memoryLimitBytes' => $report->integer('memory_stats.limit'),
        ]);
    }

    /**
     * @param  Fluent<string, mixed>  $report
     */
    private static function cpuPercentOf(Fluent $report): float|null
    {
        $total = $report->integer('cpu_stats.system_cpu_usage') - $report->integer('precpu_stats.system_cpu_usage');
        $cores = $report->integer('cpu_stats.online_cpus', count($report->array('cpu_stats.cpu_usage.percpu_usage')));

        if (! self::canMeasureCpu($report, $total, $cores)) {
            return null;
        }

        $used = $report->integer('cpu_stats.cpu_usage.total_usage') - $report->integer('precpu_stats.cpu_usage.total_usage');

        return max(0, $used) / $total * $cores * 100;
    }

    /**
     * @param  Fluent<string, mixed>  $report
     */
    private static function canMeasureCpu(Fluent $report, int $total, int $cores): bool
    {
        return $total > 0 && $cores > 0 && $report->integer('precpu_stats.system_cpu_usage') > 0;
    }
}
