<?php

declare(strict_types=1);

namespace App\Http;

use App\Docker\Contracts\DockerService;
use App\Docker\Data\ContainerUsage;
use App\Docker\Dtos\ContainerSummary;
use App\Drivers\AgentContainerService;
use App\Http\Requests\Services\Data\ServiceListItemData;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Installation\Contracts\AppContext;
use App\Installation\Dtos\InstallationService;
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
        private DockerService $docker,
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

        $items = array_map(
            static fn (InstallationService $service) => ServiceListItemData::engineItem($service, $usage),
            $snapshot->services(),
        );

        $machine = $this->installation->isHosted() ? $usage->machine : null;

        return ServicesPageData::page(
            ServiceGroup::Engine,
            $snapshot->isAvailable,
            $snapshot->observedAt,
            $items,
            $machine,
        );
    }

    private function agents(): ServicesPageData
    {
        try {
            $containers = $this->docker->containers();
        } catch (ConnectionException|RequestException) {
            return ServicesPageData::page(ServiceGroup::Agents, false, null, []);
        }

        $items = array_map($this->agentItem(...), $containers);

        return ServicesPageData::page(ServiceGroup::Agents, true, null, $items);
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

    private function hasTurnLabel(ContainerSummary $container): bool
    {
        return isset($container->labels[AgentContainerService::TURN_LABEL]);
    }

    private function isContainerStopped(ContainerSummary $container): bool
    {
        return $container->state !== 'running';
    }
}
