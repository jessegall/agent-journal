<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\ProjectPluginPageData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Pages\Concerns\HasPluginSteps;
use Domain\Plugins\Http\Requests\PluginProjectShowRequest;
use Domain\Plugins\Http\Requests\ProjectPluginRequest;
use Domain\Plugins\Http\Support\ProjectPluginReader;
use Domain\Plugins\Models\ProjectPlugin;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plugin on one project: whether it is on there, its settings, its last checks and its release.
 */
#[TypeScript]
#[Policy(ProjectPlugin::class, Authorize::Read)]
#[Route('/plugins/{plugin}/projects/{project}', 'plugins.projects.show')]
#[PageRequest(PluginProjectShowRequest::class)]
final class PluginProjectPage extends PluginsPageLayout
{
    use HasPluginSteps;

    #[Hidden, FromContainer(ProjectPluginRequest::class)]
    public ProjectPluginRequest $request;

    #[Hidden, FromContainer(ProjectPluginReader::class)]
    public ProjectPluginReader $choices;

    /**
     * How the plugin stands on the project.
     */
    #[Computed]
    public LiveProp|ProjectPluginPageData $choice {
        get => DataResolver::liveReadOf($this->readChoice(...), [PluginEvent::class]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'plugins/Project';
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
        return $this->stepsTo($this->request->plugin());
    }

    /**
     * How the plugin stands on the project now.
     */
    private function readChoice(): ProjectPluginPageData
    {
        return $this->choices->read($this->request->record(), $this->request->project(), $this->request->plugin());
    }
}
