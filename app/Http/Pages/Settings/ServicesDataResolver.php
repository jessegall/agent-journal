<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Drivers\AgentContainer;
use App\Drivers\DockerLoginLauncher;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Http\Data\AgentContainerItemData;
use App\Http\Data\EngineServiceItemData;
use App\Http\Data\ServicesData;
use App\Http\Data\ServicesLabelsData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\ServiceLogRequest;
use Carbon\CarbonImmutable;
use Override;

/**
 * The journal's own services as the updater last reported them and the agent daemon's containers, for the Services
 * section.
 *
 * @implements PageResolver<ServicesData>
 */
final readonly class ServicesDataResolver implements PageResolver
{
    /**
     * How long after its last report the updater counts as not reporting; it reports every 10 seconds.
     */
    private const int SILENT_AFTER_SECONDS = 60;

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
        $shown = array_filter($this->docker->containers(), self::isShown(...));
        $agents = array_values(array_map($this->agentItemOf(...), $shown));

        return ServicesData::from([
            'engine' => $engine,
            'agents' => $agents,
            'reportedAt' => $reportedAt->map(self::isoOf(...)),
            'staleNotice' => $this->staleNotice($reportedAt),
            'labels' => $this->labels(),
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
            ->role(self::roleOf($container->service))
            ->isRunning($container->isRunning())
            ->statusLabel($this->stateLabel($container->state))
            ->health($container->health)
            ->startedAt($container->startedAt)
            ->restarts($container->restarts)
            ->cpu($usage->map(static fn (ContainerUsage $found): string => $found->cpu))
            ->memory($usage->map(static fn (ContainerUsage $found): string => $found->memory))
            ->logHref(route('settings.services.log', ['container' => $container->name]))
            ->build();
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
     */
    private function agentItemOf(ContainerSummary $container): AgentContainerItemData
    {
        $name = ltrim($container->names[0] ?? $container->id, '/');
        $createdAt = CarbonImmutable::createFromTimestamp($container->created)->toIso8601String();

        return AgentContainerItemData::from([
            'container' => $name,
            'purpose' => $this->purposeOf($name),
            'owner' => $this->ownerOf($container),
            'isRunning' => $container->state === 'running',
            'statusLabel' => $this->stateLabel($container->state),
            'createdAt' => $createdAt,
            'logHref' => route('settings.services.log', [
                'container' => $name,
                ServiceLogRequest::AGENT => '1',
            ]),
        ]);
    }

    /**
     * What the agent daemon's container is for, read from the start of its name.
     */
    private function purposeOf(string $name): string
    {
        return match (true) {
            str_starts_with($name, AgentContainer::NAME_PREFIX) => __('core.pages.settings.services.purposes.agent'),
            str_starts_with(
                $name,
                DockerLoginLauncher::CONTAINER_PREFIX,
            ) => __('core.pages.settings.services.purposes.sign_in'),
            default => __('core.pages.settings.services.purposes.program'),
        };
    }

    /**
     * The name of the agent whose program the container runs; none for a container of no agent.
     *
     * @param  ContainerSummary  $container
     * @return Option<string>
     */
    private function ownerOf(ContainerSummary $container): Option
    {
        return $container->actorId()->map($this->names->nameOf(...));
    }

    /**
     * The words for a container's state, or the state as Docker writes it when the journal has none.
     */
    private function stateLabel(string $state): string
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
     * What the service of the journal does; none for a service the journal does not know.
     *
     * @param  string  $service
     * @return Option<string>
     */
    private static function roleOf(string $service): Option
    {
        $key = match ($service) {
            'app' => 'core.pages.settings.services.roles.app',
            'web' => 'core.pages.settings.services.roles.web',
            'reverb' => 'core.pages.settings.services.roles.reverb',
            'scheduler' => 'core.pages.settings.services.roles.scheduler',
            'queue' => 'core.pages.settings.services.roles.queue',
            'turns' => 'core.pages.settings.services.roles.turns',
            'images' => 'core.pages.settings.services.roles.images',
            'signins' => 'core.pages.settings.services.roles.signins',
            'credentials' => 'core.pages.settings.services.roles.credentials',
            'postgres' => 'core.pages.settings.services.roles.postgres',
            'redis' => 'core.pages.settings.services.roles.redis',
            'agent-docker' => 'core.pages.settings.services.roles.agent_docker',
            default => null,
        };

        return Option::fromValue($key)->map(self::textOf(...));
    }

    /**
     * The text of a key in the language files.
     */
    private static function textOf(string $key): string
    {
        return __($key);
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

        $silentSeconds = (int) $reportedAt->get()->diffInSeconds(CarbonImmutable::now(), true);
        $silentMinutes = intdiv($silentSeconds, 60);

        if ($silentSeconds < self::SILENT_AFTER_SECONDS) {
            return new None();
        }

        $line = trans_choice('core.pages.settings.services.silent', $silentMinutes, ['minutes' => $silentMinutes]);

        return Option::fromValue($line);
    }

    /**
     * The words of the section.
     */
    private function labels(): ServicesLabelsData
    {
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
            ->notReported(__('core.pages.settings.services.labels.not_reported'))
            ->noAgentsTitle(__('core.pages.settings.services.labels.no_agents_title'))
            ->noAgentsText(__('core.pages.settings.services.labels.no_agents_text'))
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
