<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use Domain\Plugins\Contracts\DashboardLocation;
use Domain\Plugins\Data\ProjectDashboardData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Http\Requests\ProjectDashboardRequest;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectsApi;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the dashboard of a plugin for one project as its page shows it.
 */
final readonly class ProjectDashboardReader
{
    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private ProjectsApi $projects,
        private DashboardBlockBuilder $blocks,
    ) {}

    /**
     * The dashboard with this page open, or its first page when none is named; not found for a plugin that is off, one
     * without a dashboard and a page it does not have.
     *
     * @param  ProjectPlugin  $choice
     * @param  DashboardLocation  $location  where it is shown
     * @param  Option<string>  $pageKey
     * @return ProjectDashboardData
     */
    public function read(
        ProjectPlugin $choice,
        DashboardLocation $location,
        Option $pageKey = new None(),
    ): ProjectDashboardData {
        if (! $choice->hasDashboard()) {
            throw new NotFoundHttpException();
        }

        $dashboard = Option::fromValue($choice->dashboard);
        $page = $pageKey->map(static fn (string $key): array => [ProjectDashboardRequest::PAGE => $key])->getOrElse([]);

        $wideHref = route('plugins.dashboards.show', [
            'project' => $choice->project_id,
            'plugin' => $choice->plugin_id,
            ...$page,
        ]);

        return ProjectDashboardData::from([
            'pluginName' => PluginManifest::nameIn($choice->release->manifest),
            'projectName' => $this->projects->findOrFailById($choice->project_id)->name,
            'href' => $location->addressOf($choice->asResource()),
            'wideHref' => $wideHref,
            'tabs' => $location->tabsBeside($choice->asResource()),
            ...$dashboard->map($this->valuesOf(?, $choice, $location, $pageKey))
                ->getOrElse([]),
            'refreshHref' => Option::when(
                $this->owners->includes($this->current->actor()),
                static fn (): string => route('plugins.dashboards.store', [$choice->plugin_id, $choice->project_id]),
            ),
        ]);
    }

    /**
     * What is known of a dashboard that was requested at least once.
     *
     * @param  PluginDashboard  $dashboard
     * @param  ProjectPlugin  $choice
     * @param  DashboardLocation  $location
     * @param  Option<string>  $pageKey
     * @return array<string, mixed>
     */
    private function valuesOf(
        PluginDashboard $dashboard,
        ProjectPlugin $choice,
        DashboardLocation $location,
        Option $pageKey = new None(),
    ): array {
        $newerCheckAt = $choice->root->checkRuns()->newestOfProject($choice->project_id)->withResult()->option()
            ->filter($dashboard->isOlderThan(?))
            ->flatMap(static fn (PluginCheckRun $run): Option => Option::fromValue($run->ended_at?->toIso8601String()));

        return [
            ...$this->openPageOf($dashboard, $choice, $location, $pageKey),
            'madeAt' => Option::fromValue($dashboard->made_at?->toIso8601String()),
            'newerCheckAt' => $newerCheckAt,
            'busySince' => Option::fromValue($dashboard->requested_at?->toIso8601String()),
            'failure' => Option::fromValue($dashboard->failure),
        ];
    }

    /**
     * The open page with its blocks and the way back; nothing before the first dashboard is made.
     *
     * @param  PluginDashboard  $dashboard
     * @param  ProjectPlugin  $choice
     * @param  DashboardLocation  $location
     * @param  Option<string>  $pageKey
     * @return array<string, mixed>
     */
    private function openPageOf(
        PluginDashboard $dashboard,
        ProjectPlugin $choice,
        DashboardLocation $location,
        Option $pageKey = new None(),
    ): array {
        if ($dashboard->pages === null) {
            return [];
        }

        $pages = array_column($dashboard->pages, null, 'key');
        $page = $pages[$pageKey->getOrElse($dashboard->start)] ?? throw new NotFoundHttpException();

        $address = $location->addressOf($choice->asResource());
        $parents = array_map(self::stepTo($address, ?), self::pagesAbove($page, $pages));

        return [
            'title' => $page['title'],
            'parents' => $parents,
            'blocks' => $this->blocks->build($page['blocks'], $choice),
        ];
    }

    /**
     * The step back to a page of the dashboard at the address.
     *
     * @param  string  $address
     * @param  array<string, mixed>  $page
     * @return BreadcrumbData
     */
    private static function stepTo(string $address, array $page): BreadcrumbData
    {
        $query = http_build_query([ProjectDashboardRequest::PAGE => $page['key']]);

        return BreadcrumbData::to($page['title'], "{$address}?{$query}");
    }

    /**
     * The pages above a page, the first one first. A page that is above itself ends the way up.
     *
     * @param  array<string, mixed>  $page
     * @param  array<string, array<string, mixed>>  $pages  by their key
     * @return list<array<string, mixed>>
     */
    private static function pagesAbove(array $page, array $pages): array
    {
        $above = [];
        $parentKey = $page['parent'] ?? null;

        while (isset($pages[$parentKey]) && ! isset($above[$parentKey])) {
            $above[$parentKey] = $pages[$parentKey];

            $parentKey = $pages[$parentKey]['parent'] ?? null;
        }

        return array_values(array_reverse($above));
    }
}
