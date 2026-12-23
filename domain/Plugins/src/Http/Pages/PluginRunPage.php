<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginFindingsData;
use Domain\Plugins\Data\PluginRunPageData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Pages\Concerns\HasPluginSteps;
use Domain\Plugins\Http\Requests\PluginCheckRunRequest;
use Domain\Plugins\Http\Requests\PluginCheckShowRequest;
use Domain\Plugins\Http\Support\PluginRunReader;
use Domain\Plugins\Http\Support\RunFindingsReader;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One check run of a plugin on a project: how it stands, what it found and how far it came.
 */
#[TypeScript]
#[Policy(PluginCheckRun::class, Authorize::Read)]
#[Route('/plugins/{plugin}/checks/{run}', 'plugins.checks.show')]
#[PageRequest(PluginCheckShowRequest::class)]
final class PluginRunPage extends PluginsPageLayout
{
    use HasPluginSteps;

    #[Hidden, FromContainer(PluginCheckRunRequest::class)]
    public PluginCheckRunRequest $request;

    #[Hidden, FromContainer(PluginRunReader::class)]
    public PluginRunReader $runs;

    #[Hidden, FromContainer(RunFindingsReader::class)]
    public RunFindingsReader $findingsReader;

    #[Hidden, FromContainer(ProjectsApi::class)]
    public ProjectsApi $projects;

    /**
     * The run as it stands now.
     */
    #[Computed]
    public LiveProp|PluginRunPageData $run {
        get => DataResolver::liveReadOf(
            fn (): PluginRunPageData => $this->runs->read($this->request->record()),
            [PluginEvent::class],
        );
    }

    /**
     * What it found, narrowed and paged by the address.
     */
    #[Computed]
    public LiveProp|PluginFindingsData $findings {
        get => DataResolver::liveReadOf(
            fn (): PluginFindingsData => $this->findingsReader->read($this->request->record()),
            [PluginEvent::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/Run';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('plugins.run.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        $run = $this->request->record();
        $steps = $this->stepsTo($this->request->plugin());

        if ($steps === []) {
            return [];
        }

        $project = $this->projects->findById($run->project_id)
            ->map(static fn (ProjectContract $project): BreadcrumbData => BreadcrumbData::to(
                $project->name,
                route('plugins.projects.show', [$run->plugin_id, $run->project_id]),
            ));

        return [...$steps, ...$project];
    }
}
