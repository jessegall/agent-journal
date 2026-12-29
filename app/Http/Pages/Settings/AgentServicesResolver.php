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
use App\Http\Data\AgentContainerItemData;
use App\Http\Data\AgentServicesData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingServiceLogRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Override;

/**
 * The containers of the agent daemon, for the Services section.
 *
 * @implements PageResolver<AgentServicesData>
 */
final readonly class AgentServicesResolver implements PageResolver
{
    public function __construct(
        private DockerService $docker,
        private ActorNameReader $names,
    ) {}

    /**
     * The containers, and what stands in their place while there are none.
     */
    #[Override]
    public function resolve(): AgentServicesData
    {
        $agents = $this->agentItems();
        $isDockerUp = $agents->isDefined();

        return AgentServicesData::from([
            'items' => $agents->getOrElse([]),
            'noAgentsTitle' => $isDockerUp
                ? __('core.pages.settings.services.labels.no_agents_title')
                : __('core.pages.settings.services.labels.docker_down_title'),
            'noAgentsText' => $isDockerUp
                ? __('core.pages.settings.services.labels.no_agents_text')
                : __('core.pages.settings.services.labels.docker_down_text'),
        ]);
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

        $names = $this->names->namesOrGone(array_values(array_unique($ownerIds)));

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
            'statusLabel' => ServicesDataResolver::stateLabel($container->state),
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
        return $container->actorId()->map(static fn (string $actorId): string => $names[$actorId]);
    }
}
