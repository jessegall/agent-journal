<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Http\Loaders\Settings\ServicesLoader;
use App\Http\Requests\Services\Data\ServiceListItemData;
use App\Http\Requests\Services\Data\ServicesInput;
use App\Http\Requests\Services\Enums\ServiceGroup;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Publishes changes observed in the updater files and the agent daemon.
 */
final readonly class InstallationChanges
{
    public function __construct(
        private InstallationUpdates $updates,
        private ServicesLoader $services,
        private Repository $cache,
        private Dispatcher $events,
    ) {}

    public function observe(): void
    {
        $update = $this->updates->last()->map(fn ($data) => $data->toArray())->getOrElse([]);
        $this->publishWhenChanged(PageData::InstallationUpdate, $update);

        $serviceStates = [];

        foreach (ServiceGroup::cases() as $group) {
            $report = ($this->services)(ServicesInput::from(['group' => $group]));
            $states = array_map($this->serviceState(...), $report->items);
            sort($states);

            $serviceStates[$group->value] = [
                $report->isAvailable,
                $report->observedAt,
                $states,
            ];
        }

        $this->publishWhenChanged(PageData::Services, $serviceStates);
    }

    /**
     * @return list<string|int|bool|null>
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
        ];
    }

    /**
     * @param  array<array-key, mixed>  $state
     */
    private function publishWhenChanged(PageData $data, array $state): void
    {
        $key = 'installation-observation:'.$data->value;
        $digest = hash('sha256', serialize($state));

        if ($this->cache->get($key) === $digest) {
            return;
        }

        $this->events->dispatch(new PageDataChanged($data));
        $this->cache->forever($key, $digest);
    }
}
