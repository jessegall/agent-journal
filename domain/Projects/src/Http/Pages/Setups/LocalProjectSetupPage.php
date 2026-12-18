<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\SystemBridge\SystemBridge;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Http\Resolvers\SetupProjectResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's second stage: the command to run in the project's folder, then the folder it reported to confirm,
 * after which the step moves on by itself.
 */
#[TypeScript]
#[Route('/setup/local', 'setup.connect.local', [RecordSetupStep::class])]
final class LocalProjectSetupPage extends SetupStepPageLayout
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
    public function title(): string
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

    /**
     * The command that links the folder, with the note about the system bridge only where it says something.
     */
    private function shownLinkCommand(): LinkCommandData
    {
        return $this->setupProject->linkCommand()->withBridgeOf($this->bridge);
    }
}
