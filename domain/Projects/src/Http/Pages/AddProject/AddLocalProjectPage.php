<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\AddProject;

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
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that shows the command to run in the project's folder, as the setup's step does, and
 * goes on by itself once the folder is linked.
 */
#[TypeScript]
#[Route('/projects/add/local', 'projects.add.local')]
final class AddLocalProjectPage extends AddProjectStepPageLayout
{
    #[Hidden, FromContainer(SetupProjectResolver::class)]
    public SetupProjectResolver $setupProject;

    /**
     * The command that links the folder it runs in, when it stops working, and the step's texts.
     */
    #[Computed]
    public ClosureLazy|LinkCommandData $linkCommand {
        get => Lazy::closure(fn (): LinkCommandData => LinkCommandData::from($this->setupProject->project()));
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
        get => route('projects.add.connected');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepComponentPath(): string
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
}
