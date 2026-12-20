<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Http\Resolvers\LinkCommandResolver;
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
#[StepComponent('components/setups/LocalProjectStep')]
final class LocalProjectDialog extends AddProjectStepDialog
{
    #[Hidden, FromContainer(LinkCommandResolver::class)]
    public LinkCommandResolver $linkCommandResolver;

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
    public NextStepData $nextStep {
        get => NextStepData::opening(
            DialogReferenceData::forRecord(ProjectAddedDialog::class, $this->linkCommandResolver->projectId()),
        );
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
    protected function stepBack(): DialogReferenceData
    {
        return DialogReferenceData::to(FolderProjectDialog::class);
    }
}
