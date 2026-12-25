<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\AppContext\BreadcrumbData;
use Domain\Plugins\Data\DashboardTabData;
use Domain\Plugins\Data\ProjectDashboardData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Http\Requests\ProjectDashboardRequest;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Models\ProjectPlugin;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the dashboard of a plugin for one project as its page shows it.
 */
final readonly class ProjectDashboardReader
{
    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private DashboardTabReader $tabs,
        private DashboardBlockBuilder $blocks,
    ) {}

    /**
     * The dashboard with this page open, or its first page when none is named; not found for a plugin that is off, one
     * without a dashboard and a page it does not have.
     *
     * @param  ProjectPlugin  $choice
     * @param  Option<string>  $pageKey
     * @return ProjectDashboardData
     */
    public function read(ProjectPlugin $choice, Option $pageKey): ProjectDashboardData
    {
        if (! $choice->hasDashboard()) {
            throw new NotFoundHttpException();
        }

        $dashboard = Option::fromValue($choice->dashboard);

        return ProjectDashboardData::from([
            'projectId' => $choice->project_id,
            'pluginId' => $choice->plugin_id,
            'pluginName' => PluginManifest::nameIn($choice->release->manifest),
            'tabs' => $this->tabsBeside($choice),
            ...$dashboard->map($this->valuesOf(?, $choice, $pageKey))
                ->getOrElse([]),
            'refreshHref' => Option::when(
                $this->owners->includes($this->current->actor()),
                static fn (): string => route('plugins.dashboards.store', [$choice->plugin_id, $choice->project_id]),
            ),
        ]);
    }

    /**
     * The project itself and the dashboard of each of its plugins, with this one open.
     *
     * @param  ProjectPlugin  $choice
     * @return list<DashboardTabData>
     */
    private function tabsBeside(ProjectPlugin $choice): array
    {
        $project = DashboardTabData::from([
            'label' => __('plugins.dashboard.project_tab'),
            'href' => route('projects.show', $choice->project_id),
        ]);

        return [$project, ...$this->tabs->tabsOf($choice->project_id, new Some($choice->plugin_id))];
    }

    /**
     * What is known of a dashboard that was requested at least once.
     *
     * @param  PluginDashboard  $dashboard
     * @param  ProjectPlugin  $choice
     * @param  Option<string>  $pageKey
     * @return array<string, mixed>
     */
    private function valuesOf(PluginDashboard $dashboard, ProjectPlugin $choice, Option $pageKey): array
    {
        $newerCheckAt = $choice->root->checkRuns()->newestOfProject($choice->project_id)->withResult()->option()
            ->filter($dashboard->isOlderThan(?))
            ->flatMap(static fn (PluginCheckRun $run): Option => Option::fromValue($run->ended_at?->toIso8601String()));

        return [
            ...$this->openPageOf($dashboard, $choice, $pageKey),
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
     * @param  Option<string>  $pageKey
     * @return array<string, mixed>
     */
    private function openPageOf(
        PluginDashboard $dashboard,
        ProjectPlugin $choice,
        Option $pageKey = new None(),
    ): array {
        if ($dashboard->pages === null) {
            return [];
        }

        $pages = array_column($dashboard->pages, null, 'key');
        $page = $pages[$pageKey->getOrElse($dashboard->start)] ?? throw new NotFoundHttpException();

        $parent = Option::fromValue($pages[$page['parent'] ?? null] ?? null)
            ->map(static fn (array $above): BreadcrumbData => BreadcrumbData::to(
                $above['title'],
                self::addressOf($choice, $above['key']),
            ));

        return [
            'title' => $page['title'],
            'parent' => $parent,
            'blocks' => $this->blocks->build($page['blocks'], $choice),
        ];
    }

    /**
     * Where a page of the dashboard opens.
     */
    private static function addressOf(ProjectPlugin $choice, string $pageKey): string
    {
        return route('plugins.dashboards.show', [
            'project' => $choice->project_id,
            'plugin' => $choice->plugin_id,
            ProjectDashboardRequest::PAGE => $pageKey,
        ]);
    }
}
