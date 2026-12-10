<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Engine\Docker\Data\ContainerUsageData;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\PageDataChanged;
use App\Deprecated\Http\Requests\Services\Data\ServiceListItemData;
use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use App\Deprecated\Http\InstallationUpdateReader;
use App\Deprecated\Http\ServiceReport;

/**
 * Publishes changes observed in the updater files and the agent daemon.
 *
 * @deprecated
 */
final readonly class InstallationChangePublisher
{
    public function __construct(
        private InstallationUpdateReader $updates,
        private ServiceReport $services,
        private Repository $cache,
        private Dispatcher $events,
    ) {}

    public function observe(): void
    {
        $update = $this->updates->notice()->toArray();
        $this->publishWhenChanged(PageData::InstallationUpdate, $update);

        $serviceStates = $this->serviceStates();

        $this->publishWhenChanged(PageData::Services, $serviceStates);
    }

    /**
     * @return list<string|int|float|bool|null>
     */
    private function serviceState(ServiceListItemData $record): array
    {
        return [
            $record->name,
            $record->state,
            $record->health,
            $record->startedAt,
            $record->restarts,
            $record->role,
            $record->usage instanceof ContainerUsageData ? $record->usage->cpuPercent : null,
            $record->usage instanceof ContainerUsageData ? $record->usage->memoryBytes : null,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $state
     */
    private function publishWhenChanged(PageData $data, array $state): void
    {
        $key = 'installation-observation:'.$data->value;
        $digest = hash('sha256', serialize($state));

        if ($this->hasSameSnapshot($key, $digest)) {
            return;
        }

        $this->events->dispatch(new PageDataChanged($data));
        $this->cache->forever($key, $digest);
    }

    /** @return array<string, array{bool, mixed, list<list<string|int|float|bool|null>>, mixed}> */
    private function serviceStates(): array
    {
        $serviceStates = [];
        $machine = $this->services->summary()->machine?->toArray();

        foreach (ServiceGroup::cases() as $group) {
            $report = $this->services->of($group);
            $states = array_map($this->serviceState(...), $report->items);
            sort($states);

            $serviceStates[$group->value] = [
                $report->isAvailable,
                $report->observedAt,
                $states,
                $machine,
            ];
        }

        return $serviceStates;
    }

    private function hasSameSnapshot(string $key, mixed $digest): bool
    {
        return $this->cache->get($key) === $digest;
    }
}
