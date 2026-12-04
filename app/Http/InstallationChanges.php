<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Http\Loaders\Settings\ServicesLoader;
use App\Http\Requests\Services\Data\ServiceRowData;
use App\Http\Requests\Services\Data\ServicesInput;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Projects\Data\FolderSearchData;
use App\Projects\Project\LocalFolderSearch;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Publishes changes observed in the updater files and the agent daemon.
 */
final readonly class InstallationChanges
{
    public function __construct(
        private InstallationUpdates $updates,
        private LocalFolderSearch $folderSearch,
        private ServicesLoader $services,
        private Repository $cache,
        private Dispatcher $events,
    ) {}

    public function observe(): void
    {
        $update = $this->updates->last()->map(fn ($data) => $data->toArray())->getOrElse([]);
        $this->publishWhenChanged(PageData::InstallationUpdate, $update);

        $search = $this->folderSearch->current();
        $this->publishWhenChanged(PageData::FolderSearch, $search instanceof FolderSearchData ? $search->toArray() : []);

        $serviceStates = [];

        foreach (ServiceGroup::cases() as $group) {
            $report = ($this->services)(ServicesInput::from(['group' => $group]));
            $rows = array_map($this->serviceState(...), $report->rows);
            sort($rows);

            $serviceStates[$group->value] = [
                $report->isAvailable,
                $report->observedAt,
                $rows,
            ];
        }

        $this->publishWhenChanged(PageData::Services, $serviceStates);
    }

    /**
     * @return list<string|int|bool|null>
     */
    private function serviceState(ServiceRowData $row): array
    {
        return [
            $row->name,
            $row->state,
            $row->health,
            $row->startedAt,
            $row->restarts,
            $row->role,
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
