<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Data\CloneProgressData;
use Domain\Integrations\Data\StepLineData;
use Domain\Integrations\Events\RepositoryImportEvent;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's step that waits while the chosen repository is copied, as the setup's, and moves on once it
 * is a project; a failed copy offers Try again.
 */
#[TypeScript]
#[StepComponent('components/setups/GithubConnectingStep')]
final class GithubConnectingDialog extends GithubStepDialog
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    /**
     * The step's texts.
     */
    #[Computed]
    public ClosureLazy|CloneProgressData $progress {
        get => Lazy::closure(static fn (): CloneProgressData => CloneProgressData::from([]));
    }

    /**
     * How far the clone came, reloaded when an import changes.
     */
    #[Computed]
    public LiveProp|string $importStatus {
        get => DataResolver::liveReadOf($this->setup->importStatus(...), [RepositoryImportEvent::class]);
    }

    /**
     * The steps of the clone, each with where it stands, reloaded when an import changes.
     *
     * @var LiveProp|list<StepLineData>
     */
    #[Computed]
    #[DataCollectionOf(StepLineData::class)]
    public LiveProp|array $importSteps {
        get => DataResolver::liveReadOf($this->setup->importSteps(...), [RepositoryImportEvent::class]);
    }

    /**
     * Where the step goes once the repository is a project: the project added.
     */
    #[Computed]
    public NextStepData $nextStep {
        get => NextStepData::opening(
            DialogReferenceData::forRecord(ProjectAddedDialog::class, $this->setup->import()->project_id->get()),
        );
    }

    /**
     * Where Try again goes: the repositories.
     */
    #[Computed]
    public NextStepData $retryStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubRepositoriesDialog::class));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return CloneProgressData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return $this->setup->import()->repository;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isStepCentred(): bool
    {
        return true;
    }
}
