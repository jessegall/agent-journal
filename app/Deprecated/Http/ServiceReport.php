<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Dtos\ContainerSummary;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Http\Requests\Services\Data\ServiceCountData;
use App\Deprecated\Http\Requests\Services\Data\ServiceListItemData;
use App\Deprecated\Http\Requests\Services\Data\ServiceSummaryData;
use App\Deprecated\Http\Requests\Services\Data\ServicesPageData;
use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Installation\Dtos\InstallationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Psr\Log\LoggerInterface;
use App\Deprecated\Http\InstallationFaultReader;
use App\Deprecated\Http\EngineUsageReader;

/**
 * A group of the installation's services as the Services page shows it: the engine's services from the updater's last
 * observation, or the containers the agent daemon holds, asked of the daemon itself.
 *
 * @deprecated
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

        return ServicesPageData::page(ServiceGroup::Engine, $snapshot->isAvailable, $snapshot->observedAt, $items);
    }

    /**
     * The counts and the machine's usage alone: no service is mapped to an item and no container's usage is read.
     */
    public function summary(): ServiceSummaryData
    {
        $snapshot = $this->faults->read(CarbonImmutable::now());
        $services = $snapshot->services();
        $failed = array_filter($services, static fn (InstallationService $service) => $service->failure !== null);
        $machine = $this->installation->isHosted() ? $this->usage->read()->machine : null;

        return ServiceSummaryData::from([
            'engine' => ['isAvailable' => $snapshot->isAvailable, 'count' => count($services)],
            'agents' => $this->agentCount(),
            'engineDown' => count($failed),
            'observedAt' => $snapshot->observedAt,
            'machine' => $machine,
        ]);
    }

    private function agentCount(): ServiceCountData
    {
        try {
            $containers = $this->docker->containers();
        } catch (ConnectionException|RequestException) {
            return ServiceCountData::from(['isAvailable' => false, 'count' => 0]);
        }

        return ServiceCountData::from(['isAvailable' => true, 'count' => count($containers)]);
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

    private function usageOf(ContainerSummary $container): ContainerUsageData|null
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
