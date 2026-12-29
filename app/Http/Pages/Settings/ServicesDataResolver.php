<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Http\Data\EngineServiceItemData;
use App\Http\Data\ServicesData;
use App\Http\Data\ServicesLabelsData;
use App\Http\Pages\Contracts\PageResolver;
use Carbon\CarbonImmutable;
use Override;

/**
 * The journal's own services as the updater last reported them, for the Services section.
 *
 * @implements PageResolver<ServicesData>
 */
final readonly class ServicesDataResolver implements PageResolver
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * The services, when they were reported and the words of the section.
     */
    #[Override]
    public function resolve(): ServicesData
    {
        $reportedAt = $this->folder->reportedAt();
        $engine = $this->engineItemsOf($this->folder->containers(), $this->folder->usages());

        return ServicesData::from([
            'engine' => $engine,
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
     * The words for a container's state, or the state as Docker writes it when the journal has none.
     */
    public static function stateLabel(string $state): string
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
