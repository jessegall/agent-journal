<?php

declare(strict_types=1);

namespace App\Http;

use App\Docker\Contracts\DockerApi;
use App\Docker\Data\ContainerUsage;
use App\Docker\Dtos\ContainerSummary;
use App\Drivers\AgentContainerService;
use App\Http\Requests\Services\Data\ServiceListItemData;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Installation\Dtos\InstallationService;
use App\Installation\Enums\InstallationServiceType;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * A group of the installation's services as the Services page shows it: the engine's services from the updater's last
 * observation, or the containers the agent daemon holds, asked of the daemon itself.
 */
final readonly class ServiceReport
{
    private const string TURN_PURPOSE = 'Agent turn';

    public function __construct(private InstallationFaultReader $faults, private DockerApi $docker) {}

    public function of(ServiceGroup $group): ServicesPageData
    {
        return match ($group) {
            ServiceGroup::Engine => $this->engine(),
            ServiceGroup::Agents => $this->agents(),
        };
    }

    private function engine(): ServicesPageData
    {
        $snapshot = $this->faults->read(CarbonImmutable::now());
        $items = array_map($this->engineItem(...), $snapshot->services());

        return $this->page(ServiceGroup::Engine, $snapshot->isAvailable, $snapshot->observedAt, $items);
    }

    private function engineItem(InstallationService $service): ServiceListItemData
    {
        $isStep = $service->type === InstallationServiceType::Step;
        $state = $service->failure?->code->value ?? ($isStep ? 'done' : 'running');

        return ServiceListItemData::from([
            'name' => $service->name,
            'isRunning' => $service->failure === null && ! $isStep,
            'state' => $state,
            'detail' => null,
            'role' => $service->role,
            'health' => $service->health,
            'startedAt' => $service->startedAt,
            'restarts' => $service->restarts,
        ]);
    }

    private function agents(): ServicesPageData
    {
        try {
            $containers = $this->docker->listContainers();
        } catch (ConnectionException|RequestException) {
            return $this->page(ServiceGroup::Agents, false, null, []);
        }

        $items = array_map($this->agentItem(...), $containers);

        return $this->page(ServiceGroup::Agents, true, null, $items);
    }

    /**
     * @param  list<ServiceListItemData>  $items
     */
    private function page(
        ServiceGroup $group,
        bool $isAvailable,
        string|null $observedAt,
        array $items,
    ): ServicesPageData {
        return ServicesPageData::from([
            'group' => $group,
            'isAvailable' => $isAvailable,
            'observedAt' => $observedAt,
            'items' => $items,
        ]);
    }

    private function agentItem(ContainerSummary $container): ServiceListItemData
    {
        return ServiceListItemData::from([
            'name' => $container->name(),
            'isRunning' => $container->state === 'running',
            'state' => $container->state,
            'detail' => $container->status,
            'role' => $this->purposeOf($container),
            'health' => '',
            'startedAt' => $container->createdAt(),
            'restarts' => 0,
            'usage' => $this->usageOf($container),
        ]);
    }

    private function usageOf(ContainerSummary $container): ContainerUsage | null
    {
        if ($container->state !== 'running') {
            return null;
        }

        try {
            return $this->docker->containerUsage($container->id);
        } catch (ConnectionException | RequestException) {
            return null;
        }
    }

    /**
     * What the journal runs an agent container for: a turn's container carries its turn label; any other says nothing.
     */
    private function purposeOf(ContainerSummary $container): string|null
    {
        if (isset($container->labels[AgentContainerService::TURN_LABEL])) {
            return self::TURN_PURPOSE;
        }

        return null;
    }
}
