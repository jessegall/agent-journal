<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Dtos;

use App\Engine\Docker\Data\ContainerUsageData;
use App\Deprecated\Http\Requests\Services\Data\MachineUsage;
use Illuminate\Support\Fluent;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class EngineUsageSnapshot extends Dto
{
    /**
     * @param array<string, list<array<string, mixed>>> $services
     */
    public function __construct(
        public readonly MachineUsage|null $machine,
        public readonly array $services,
    ) {}

    public function usageOf(string $name): ContainerUsageData|null
    {
        if ($this->hasNoServiceUsage($name)) {
            return null;
        }

        $replicas = $this->services[$name];

        $usage = array_map(fn (array $replica) => ContainerUsageData::fromReport(new Fluent($replica)), $replicas);

        return $this->combined($usage);
    }

    /**

     * @param list<ContainerUsageData> $usage

     */
    private function combined(array $usage): ContainerUsageData
    {
        $cpu = array_column($usage, 'cpuPercent');
        $used = array_column($usage, 'memoryBytes');
        $limit = array_column($usage, 'memoryLimitBytes');

        $samples = array_filter($cpu, is_float(...));
        $percentage = $this->percentage($samples);

        return ContainerUsageData::from([
            'cpuPercent' => $percentage,
            'memoryBytes' => array_sum($used),
            'memoryLimitBytes' => array_sum($limit),
        ]);
    }

    /**

     * @param array<int, float> $samples

     */
    private function percentage(array $samples): float|null
    {
        if (! $this->hasSamples($samples)) {
            return null;
        }

        return array_sum($samples);
    }

    public static function none(): self
    {
        return new self(null, []);
    }

    /**
     * @param  array<array-key, mixed>  $samples
     *
     * @phpstan-assert-if-true !array{} $samples
     */
    private function hasSamples(array $samples): bool
    {
        return $samples !== [];
    }

    private function hasNoServiceUsage(string $name): bool
    {
        return ! isset($this->services[$name]) || $this->services[$name] === [];
    }

    public static function decode(string $bytes): self
    {
        return self::from(json_decode($bytes, true, flags: JSON_THROW_ON_ERROR));
    }
}
