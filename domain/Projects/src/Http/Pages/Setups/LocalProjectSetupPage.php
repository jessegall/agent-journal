<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Http\Resolvers\SetupProjectResolver;
use Inertia\LiveProp;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's second stage: the command to run in the project's folder, which links it, after which the step
 * moves on by itself.
 */
#[TypeScript]
#[Route('/setup/local', 'setup.connect.local', [RecordSetupStep::class])]
final class LocalProjectSetupPage extends SetupStepPageLayout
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
        get => $this->stageAfter();
    }

    /**
     * The step under the domain's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/LocalProject';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return LinkCommandData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return LinkCommandData::line();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isWide(): bool
    {
        return true;
    }
}
