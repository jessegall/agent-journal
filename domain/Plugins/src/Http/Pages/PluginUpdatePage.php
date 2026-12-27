<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginUpdateData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Pages\Concerns\HasPluginSteps;
use Domain\Plugins\Http\Requests\PluginProjectUpdateRequest;
use Domain\Plugins\Http\Requests\ProjectPluginRequest;
use Domain\Plugins\Http\Support\PluginUpdateReader;
use Domain\Plugins\Models\ProjectPlugin;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An update of one project to another release of its plugin: what changes, before anyone applies it.
 */
#[TypeScript]
#[Policy(ProjectPlugin::class, Authorize::Read)]
#[Route('/plugins/{plugin}/projects/{project}/update/{release}', 'plugins.projects.update')]
#[PageRequest(PluginProjectUpdateRequest::class)]
final class PluginUpdatePage extends PluginsPageLayout
{
    use HasPluginSteps;

    #[Hidden, FromContainer(ProjectPluginRequest::class)]
    public ProjectPluginRequest $request;

    #[Hidden, FromContainer(PluginUpdateReader::class)]
    public PluginUpdateReader $updates;

    /**
     * What the update changes and whether the viewer may apply it.
     */
    #[Computed]
    public LiveProp|PluginUpdateData $update {
        get => DataResolver::liveReadInRecord(
            $this->readUpdate(...),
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
        return 'plugins/Update';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('plugins.update.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        $plugin = $this->request->plugin();
        $project = $this->request->project();

        return [
            ...$this->stepsTo($plugin),
            BreadcrumbData::to($project->name, route('plugins.projects.show', [$plugin->id, $project->id])),
        ];
    }

    /**
     * The update as it stands now.
     */
    private function readUpdate(): PluginUpdateData
    {
        $project = $this->request->project();

        return $this->updates->read(
            $this->request->plugin(),
            $this->request->record(),
            $this->request->candidate(),
            $project->name,
        );
    }
}
