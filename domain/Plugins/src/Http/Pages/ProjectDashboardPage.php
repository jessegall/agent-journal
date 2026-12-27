<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\ProjectDashboardData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Requests\ProjectDashboardRequest;
use Domain\Plugins\Http\Support\ProjectDashboardLocation;
use Domain\Plugins\Http\Support\ProjectDashboardReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The dashboard of a plugin for a project, over the whole width. Whoever may open the project sees it.
 */
#[TypeScript]
#[PageRequest(ProjectDashboardRequest::class)]
#[Route('/projects/{project}/plugins/{plugin}', 'plugins.dashboards.show')]
final class ProjectDashboardPage extends PluginsPageLayout
{
    #[Hidden, FromContainer(ProjectDashboardRequest::class)]
    public ProjectDashboardRequest $request;

    #[Hidden, FromContainer(ProjectDashboardReader::class)]
    public ProjectDashboardReader $dashboards;

    #[Hidden, FromContainer(ProjectDashboardLocation::class)]
    public ProjectDashboardLocation $location;

    /**
     * The open page of the dashboard, read again after each event of a plugin.
     */
    #[Computed]
    public LiveProp|ProjectDashboardData $dashboard {
        get => DataResolver::liveReadInRecord(
            $this->readDashboard(...),
            [PluginEvent::class],
            $this->request->place(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/Dashboard';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->project()->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('plugins.dashboard.projects'), route('projects.index'))];
    }

    /**
     * The dashboard with the page the address names.
     */
    private function readDashboard(): ProjectDashboardData
    {
        return $this->dashboards->read($this->request->record(), $this->location, $this->request->pageKey());
    }
}
