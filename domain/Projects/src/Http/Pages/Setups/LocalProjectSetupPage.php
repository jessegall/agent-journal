<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Http\Requests\SetupConnectLocalRequest;
use Domain\Projects\Http\Resolvers\LinkCommandResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's second stage: the command to run in the project's folder, then the folder it reported to confirm,
 * after which the step moves on by itself.
 */
#[TypeScript]
#[Route('/setup/local', 'setup.connect.local', [RecordSetupStep::class])]
#[PageRequest(SetupConnectLocalRequest::class)]
final class LocalProjectSetupPage extends SetupStepPageLayout
{
    /**
     * The command that links the folder it runs in and when it stops working, or the folder that waits for confirmation
     * once the command ran, and whether the folder is linked, reloaded when a project changes.
     */
    #[DataResolver(LinkCommandResolver::class, reloadSignals: [ProjectEvent::class])]
    public LiveProp|LinkCommandData $linkCommand;

    /**
     * Where the step moves on to once the folder is linked.
     */
    #[Computed]
    public ClosureLazy|NextStepData $nextStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at($this->stageAfter()));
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
}
