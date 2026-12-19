<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

use App\Engine\SystemBridge\SystemBridge;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Http\Layouts\AddProjectStepPageLayout;
use Domain\Projects\Http\Resolvers\SetupProjectResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that shows the command to run in the project's folder and then the folder it reported
 * to confirm, as the setup's step does, and goes on by itself once the folder is linked.
 */
#[TypeScript]
#[Route('/projects/add/local', 'projects.add.local')]
final class AddLocalProjectPage extends AddProjectStepPageLayout
{
    #[Hidden, FromContainer(SetupProjectResolver::class)]
    public SetupProjectResolver $setupProject;

    #[Hidden, FromContainer(SystemBridge::class)]
    public SystemBridge $bridge;

    /**
     * The command that links the folder it runs in and when it stops working, or the folder that waits for confirmation
     * once the command ran, and the step's texts, reloaded when a project changes.
     */
    #[Computed]
    public LiveProp|LinkCommandData $linkCommand {
        get => DataResolver::liveReadOf($this->shownLinkCommand(...), [ProjectEvent::class]);
    }

    /**
     * Whether the folder is linked, reloaded when a project changes, so the step moves on once it is.
     */
    #[Computed]
    public LiveProp|bool $isLinked {
        get => DataResolver::liveReadOf($this->setupProject->isLinked(...), [ProjectEvent::class]);
    }

    /**
     * Where the step moves on to once the folder is linked.
     */
    #[Computed]
    public string $nextHref {
        get => route('projects.add.connected', $this->setupProject->project()->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/setups/LocalProjectStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return LinkCommandData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return LinkCommandData::line();
    }

    /**
     * The way back is the folder step, where the command way started.
     */
    #[Override]
    protected function stepBack(): string
    {
        return route('projects.add.folder');
    }

    /**
     * The command that links the folder, with the note about the system bridge only where it says something.
     */
    private function shownLinkCommand(): LinkCommandData
    {
        return $this->setupProject->linkCommand()->withBridgeOf($this->bridge);
    }
}
