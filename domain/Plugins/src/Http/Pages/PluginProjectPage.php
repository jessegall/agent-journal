<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Plugins\Data\PluginFolderOfferData;
use Domain\Plugins\Data\ProjectPluginPageData;
use Domain\Plugins\Events\PluginEvent;
use Domain\Plugins\Http\Layouts\PluginsPageLayout;
use Domain\Plugins\Http\Pages\Concerns\HasPluginSteps;
use Domain\Plugins\Http\Requests\PluginProjectShowRequest;
use Domain\Plugins\Http\Support\FolderOfferReader;
use Domain\Plugins\Http\Support\ProjectPluginReader;
use Domain\Plugins\Models\ProjectPlugin;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plugin on one project: whether it is on there, its settings, its last checks and its release.
 */
#[TypeScript]
#[PageRequest(PluginProjectShowRequest::class)]
#[Policy(ProjectPlugin::class, Authorize::Read)]
#[Route('/plugins/{plugin}/projects/{project}', 'plugins.projects.show')]
final class PluginProjectPage extends PluginsPageLayout
{
    use HasPluginSteps;

    #[Hidden, FromContainer(PluginProjectShowRequest::class)]
    public PluginProjectShowRequest $request;

    #[Hidden, FromContainer(ProjectPluginReader::class)]
    public ProjectPluginReader $choices;

    #[Hidden, FromContainer(FolderOfferReader::class)]
    public FolderOfferReader $offers;

    /**
     * How the plugin stands on the project.
     */
    #[Computed]
    public LiveProp|ProjectPluginPageData $choice {
        get => DataResolver::liveReadInRecord(
            $this->readChoice(...),
            [PluginEvent::class, AccountListEvent::class],
            $this->request->place(),
        );
    }

    /**
     * The folders the open list can get, by what is typed.
     *
     * @var OptionalProp|list<PluginFolderOfferData>
     */
    #[Computed]
    public OptionalProp|array $folderOffers {
        get => Inertia::optional($this->readOffers(...));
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
     * The folders for the list and the words of the visit.
     *
     * @return list<PluginFolderOfferData>
     */
    private function readOffers(): array
    {
        $choice = $this->request->record();

        return $this->offers->offersFor($choice, $this->request->folderList(), $this->request->words());
    }

    /**
     * How the plugin stands on the project now.
     */
    private function readChoice(): ProjectPluginPageData
    {
        return $this->choices->read($this->request->record(), $this->request->project(), $this->request->plugin());
    }
}
