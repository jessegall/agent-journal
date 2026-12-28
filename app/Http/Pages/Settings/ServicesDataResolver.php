<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Drivers\DockerLoginLauncher;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Http\Data\AgentContainerItemData;
use App\Http\Data\EngineServiceItemData;
use App\Http\Data\ServicesData;
use App\Http\Data\ServicesLabelsData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingServiceLogRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Override;

/**
 * The journal's own services as the updater last reported them and the agent daemon's containers, for the Services
 * section.
 *
 * @implements PageResolver<ServicesData>
 */
final readonly class ServicesDataResolver implements PageResolver
{
    public function __construct(
        private UpdateFolder $folder,
        private DockerService $docker,
        private ActorNameReader $names,
    ) {}

    /**
     * The services, the containers, when they were reported and the words of the section.
     */
    #[Override]
    public function resolve(): ServicesData
    {
        $reportedAt = $this->folder->reportedAt();
        $engine = $this->engineItemsOf($this->folder->containers(), $this->folder->usages());
        $agents = $this->agentItems();

        return ServicesData::from([
            'engine' => $engine,
            'agents' => $agents->getOrElse([]),
            'reportedAt' => $reportedAt->map(self::isoOf(...)),
            'staleNotice' => $this->staleNotice($reportedAt),
            'labels' => $this->labels($agents->isDefined()),
        ]);
    }

    /**
     * The items of the journal's own containers, each numbered when its service runs more than one.
     *
     * @param  list<ReportedContainer>  $containers
     * @param  array<string, ContainerUsage>  $usages
     * @return list<EngineServiceItemData>
     */
    private function engineItemsOf(array $containers, array $usages): array
    {
        $services = array_column($containers, 'service');
        $serviceCounts = array_count_values($services);
        $engine = [];

        foreach ($containers as $container) {
            $usage = Option::fromValue($usages[$container->name] ?? null);

            $engine[] = $this->engineItemOf($container, $serviceCounts, $usage);
        }

        return $engine;
    }

    /**
     * The item of one of the journal's own containers, numbered when its service runs more than one.
     *
     * @param  ReportedContainer  $container
     * @param  array<string, int>  $serviceCounts
     * @param  Option<ContainerUsage>  $usage
     * @return EngineServiceItemData
     */
    private function engineItemOf(
        ReportedContainer $container,
        array $serviceCounts,
        Option $usage = new None(),
    ): EngineServiceItemData {
        $isReplica = $serviceCounts[$container->service] > 1;
        $name = $isReplica ? "{$container->service} {$container->number}" : $container->service;

        return EngineServiceItemData::builder()
            ->container($container->name)
            ->name($name)
            ->role($container->role())
            ->isRunning($container->isRunning())
            ->statusLabel(self::stateLabel($container->state))
            ->health($container->health)
            ->startedAt($container->startedAt)
            ->restarts($container->restarts)
            ->cpu($usage->map(static fn (ContainerUsage $found): string => $found->cpu))
            ->memory($usage->map(static fn (ContainerUsage $found): string => $found->memory))
            ->logHref(route('settings.services.log', ['container' => $container->name]))
            ->build();
    }

    /**
     * The items of the agent daemon's containers; none while the daemon does not answer.
     *
     * @return Option<list<AgentContainerItemData>>
     */
    private function agentItems(): Option
    {
        try {
            $containers = $this->docker->containers();
        } catch (ConnectionException) {
            return new None();
        }

        $shown = array_filter($containers, self::isShown(...));

        $ownerIds = array_merge([], ...array_map(
            static fn (ContainerSummary $container): array => [...$container->actorId()],
            array_values($shown),
        ));

        $names = $this->names->namesOf(array_values(array_unique($ownerIds)));

        return new Some(array_values(array_map(self::agentItemOf(?, $names), $shown)));
    }

    /**
     * Whether the list shows the container; a check of an image is gone again within seconds.
     */
    private static function isShown(ContainerSummary $container): bool
    {
        return ! $container->isProbe();
    }

    /**
     * The item of one of the agent daemon's containers.
     *
     * @param  ContainerSummary  $container
     * @param  array<string, string>  $names  of the agents, by their actor id
     * @return AgentContainerItemData
     */
    private static function agentItemOf(ContainerSummary $container, array $names): AgentContainerItemData
    {
        $name = $container->name();
        $createdAt = CarbonImmutable::createFromTimestamp($container->created)->toIso8601String();

        return AgentContainerItemData::from([
            'container' => $name,
            'purpose' => self::purposeOf($container)->label(),
            'owner' => self::ownerOf($container, $names),
            'isRunning' => $container->isRunning(),
            'statusLabel' => self::stateLabel($container->state),
            'createdAt' => $createdAt,
            'logHref' => route('settings.services.log', [
                'container' => $name,
                SettingServiceLogRequest::AGENT => '1',
            ]),
        ]);
    }

    /**
     * What the agent daemon's container is for.
     */
    private static function purposeOf(ContainerSummary $container): ContainerPurpose
    {
        return $container->purpose()->getOrElse(self::purposeByName($container->name()));
    }

    /**
     * What a container made before 26 December 2026 is for, by the start of its name, as it carries no label. This can go
     * once no journal runs one of those: an agent keeps its container until its image, account or folder changes.
     */
    private static function purposeByName(string $name): ContainerPurpose
    {
        return match (true) {
            str_starts_with($name, AgentContainer::NAME_PREFIX) => ContainerPurpose::Agent,
            str_starts_with($name, DockerLoginLauncher::CONTAINER_PREFIX) => ContainerPurpose::SignIn,
            default => ContainerPurpose::Driver,
        };
    }

    /**
     * The name of the agent whose driver the container runs; none for a container of no agent.
     *
     * @param  ContainerSummary  $container
     * @param  array<string, string>  $names
     * @return Option<string>
     */
    private static function ownerOf(ContainerSummary $container, array $names): Option
    {
        return $container->actorId()->map(static fn (string $actorId): string => $names[$actorId] ?? $actorId);
    }

    /**
     * The words for a container's state, or the state as Docker writes it when the journal has none.
     */
    private static function stateLabel(string $state): string
    {
        return match ($state) {
            'running' => __('core.pages.settings.services.states.running'),
            'exited', 'dead' => __('core.pages.settings.services.states.exited'),
            'restarting' => __('core.pages.settings.services.states.restarting'),
            'created' => __('core.pages.settings.services.states.created'),
            'paused' => __('core.pages.settings.services.states.paused'),
            default => $state,
        };
    }

    /**
     * The notice that the updater stopped reporting, or none while it reports.
     *
     * @param  Option<CarbonImmutable>  $reportedAt
     * @return Option<string>
     */
    private function staleNotice(Option $reportedAt = new None()): Option
    {
        if ($reportedAt->isEmpty()) {
            return Option::fromValue(__('core.pages.settings.services.never_reported'));
        }

        return Option::when(
            ! $this->folder->isReporting(),
            static fn (): string => __('core.pages.settings.services.silent'),
        );
    }

    /**
     * The words of the section.
     */
    private function labels(bool $isDockerUp): ServicesLabelsData
    {
        $noAgentsTitle = $isDockerUp
            ? __('core.pages.settings.services.labels.no_agents_title')
            : __('core.pages.settings.services.labels.docker_down_title');

        $noAgentsText = $isDockerUp
            ? __('core.pages.settings.services.labels.no_agents_text')
            : __('core.pages.settings.services.labels.docker_down_text');

        return ServicesLabelsData::builder()
            ->engineTab(__('core.pages.settings.services.labels.engine_tab'))
            ->agentsTab(__('core.pages.settings.services.labels.agents_tab'))
            ->service(__('core.pages.settings.services.labels.service'))
            ->status(__('core.pages.settings.services.labels.status'))
            ->health(__('core.pages.settings.services.labels.health'))
            ->since(__('core.pages.settings.services.labels.since'))
            ->restarts(__('core.pages.settings.services.labels.restarts'))
            ->cpu(__('core.pages.settings.services.labels.cpu'))
            ->memory(__('core.pages.settings.services.labels.memory'))
            ->container(__('core.pages.settings.services.labels.container'))
            ->purpose(__('core.pages.settings.services.labels.purpose'))
            ->reported(__('core.pages.settings.services.labels.reported'))
            ->noAgentsTitle($noAgentsTitle)
            ->noAgentsText($noAgentsText)
            ->copyLog(__('core.pages.settings.services.labels.copy_log'))
            ->emptyLog(__('core.pages.settings.services.labels.empty_log'))
            ->build();
    }

    /**
     * The time as the frontend reads it.
     */
    private static function isoOf(CarbonImmutable $time): string
    {
        return $time->toIso8601String();
    }
}
