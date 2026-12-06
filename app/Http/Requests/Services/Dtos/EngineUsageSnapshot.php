<?php

declare(strict_types=1);

namespace App\Http\Requests\Services\Dtos;

use App\Docker\Data\ContainerUsage;
use App\Http\Requests\Services\Data\MachineUsage;
use Illuminate\Support\Fluent;
use Spatie\LaravelData\Dto;

final class EngineUsageSnapshot extends Dto
{
    /** @param array<string, list<array<string, mixed>>> $services */
    public function __construct(
        public readonly MachineUsage|null $machine,
        public readonly array $services,
    ) {}

    public function usageOf(string $name): ContainerUsage|null
    {
        $replicas = $this->services[$name] ?? [];

        if ($replicas === []) {
            return null;
        }

        $usage = array_map(fn (array $replica) => ContainerUsage::fromReport(new Fluent($replica)), $replicas);
        $cpu = array_filter(array_column($usage, 'cpuPercent'), is_float(...));
        $used = array_sum(array_column($usage, 'memoryBytes'));
        $limit = array_sum(array_column($usage, 'memoryLimitBytes'));

        $percentage = $this->percentage($cpu);

        return ContainerUsage::from([
            'cpuPercent' => $percentage,
            'memoryBytes' => $used,
            'memoryLimitBytes' => $limit,
        ]);
    }

    /** @param array<int, float> $samples */
    private function percentage(array $samples): float|null
    {
        if ($samples === []) {
            return null;
        }

        return array_sum($samples);
    }

    public static function none(): self
    {
        return new self(null, []);
    }
}
