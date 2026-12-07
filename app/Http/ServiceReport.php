<?php

declare(strict_types=1);

namespace App\Http;

use App\Docker\Contracts\DockerApi;
use App\Docker\Data\ContainerUsage;
use App\Docker\Dtos\ContainerSummary;
use App\Drivers\AgentContainerLabel;
use App\Http\Requests\Services\Data\MachineUsage;
use App\Http\Requests\Services\Data\ServiceListItemData;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Services\Dtos\EngineUsageSnapshot;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Installation\Contracts\AppContext;
use App\Installation\Dtos\InstallationService;
use App\Installation\Enums\InstallationServiceType;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Psr\Log\LoggerInterface;

/**
 * A group of the installation's services as the Services page shows it: the engine's services from the updater's last
 * observation, or the containers the agent daemon holds, asked of the daemon itself.
 */
final readonly class ServiceReport
{
    private const string TURN_PURPOSE = 'Agent turn';

    public function __construct(
        private InstallationFaultReader $faults,
        private DockerApi $docker,
        private EngineUsageReader $usage,
        private AppContext $installation,
        private LoggerInterface $logger,
    ) {}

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
        $usage = $this->usage->read();
        $items = array_map(fn (InstallationService $service) => $this->engineItem($service, $usage), $snapshot->services());
        $machine = $this->installation->isHosted() ? $usage->machine : null;

        return $this->page(ServiceGroup::Engine, $snapshot->isAvailable, $snapshot->observedAt, $items, $machine);
    }

    private function engineItem(InstallationService $service, EngineUsageSnapshot $usage): ServiceListItemData
    {
        $isStep = $service->type === InstallationServiceType::Step;
        $state = $service->failure?->code->value ?? ($isStep ? 'done' : 'running');
        $running = $service->failure === null && ! $isStep;
        $measurement = $usage->usageOf($service->name);

        return ServiceListItemData::from([
            'status' => $service->status,
            'isRunning' => $running,
            'state' => $state,
            'detail' => null,
            'usage' => $running ? $measurement : null,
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
        MachineUsage|null $machine = null,
    ): ServicesPageData {
        return ServicesPageData::from([
            'group' => $group,
            'isAvailable' => $isAvailable,
            'observedAt' => $observedAt,
            'items' => $items,
            'machine' => $machine,
        ]);
    }

    private function agentItem(ContainerSummary $container): ServiceListItemData
    {
        return ServiceListItemData::from([
            'status' => [
                'name' => $container->name(),
                'role' => $this->purposeOf($container),
                'health' => '',
                'startedAt' => $container->createdAt(),
                'restarts' => 0,
            ],
            'isRunning' => $container->state === 'running',
            'state' => $container->state,
            'detail' => $container->status,
            'usage' => $this->usageOf($container),
        ]);
    }

    private function usageOf(ContainerSummary $container): ContainerUsage|null
    {
        if ($this->isContainerStopped($container)) {
            return null;
        }

        try {
            return $this->docker->containerUsage($container->id);
        } catch (ConnectionException|RequestException $failure) {
            $this->logger->notice('Docker did not report the container’s usage.', ['exception' => $failure]);

            return null;
        }
    }

    /**
     * What the journal runs an agent container for: a turn's container carries its turn label; any other says nothing.
     */
    private function purposeOf(ContainerSummary $container): string|null
    {
        if ($this->hasTurnLabel($container)) {
            return self::TURN_PURPOSE;
        }

        return null;
    }

    private function hasTurnLabel(\App\Docker\Dtos\ContainerSummary $container): bool
    {
        return isset($container->labels[AgentContainerLabel::TURN_LABEL]);
    }

    private function isContainerStopped(\App\Docker\Dtos\ContainerSummary $container): bool
    {
        return $container->state !== 'running';
    }
}
