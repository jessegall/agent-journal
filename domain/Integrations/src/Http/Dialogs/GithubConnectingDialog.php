<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Data\CloneProgressData;
use Domain\Integrations\Data\StepLineData;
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
        get => Lazy::closure(static fn (): CloneProgressData => CloneProgressData::from());
    }

    /**
     * How far the clone came, reloaded when an import changes.
     */
    #[Computed]
    public LiveProp|string $importStatus {
        get => DataResolver::liveReadWithLateEvents($this->setup->importStatus(...), $this->setup->importEvents(...));
    }

    /**
     * Why it did not become a project, reloaded when an import changes.
     */
    #[Computed]
    public LiveProp|string $importFailure {
        get => DataResolver::liveReadWithLateEvents($this->setup->importFailure(...), $this->setup->importEvents(...));
    }

    /**
     * The steps of the clone, each with where it stands, reloaded when an import changes.
     *
     * @var LiveProp|list<StepLineData>
     */
    #[Computed]
    #[DataCollectionOf(StepLineData::class)]
    public LiveProp|array $importSteps {
        get => DataResolver::liveReadWithLateEvents($this->setup->importSteps(...), $this->setup->importEvents(...));
    }

    /**
     * Where the step goes once the repository is a project: the project added.
     */
    #[Computed]
    public LiveProp|NextStepData $nextStep {
        get => DataResolver::liveReadWithLateEvents($this->nextStepNow(...), $this->setup->importEvents(...));
    }

    /**
     * Where Try again goes: the repositories.
     */
    #[Computed]
    public NextStepData $retryStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubRepositoriesDialog::class));
    }

    /**
     * The project added once there is one.
     */
    private function nextStepNow(): NextStepData
    {
        return NextStepData::opening($this->setup->importedProjectId()
            ->map(
                static fn (string $id): DialogReferenceData => DialogReferenceData::forRecord(
                    ProjectAddedDialog::class,
                    $id,
                ),
            )
            ->getOrElse(DialogReferenceData::to(GithubRepositoriesDialog::class)));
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
