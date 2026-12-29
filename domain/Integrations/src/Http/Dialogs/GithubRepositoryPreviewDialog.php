<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use Inertia\LiveProp;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Data\BranchPickerData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Http\Resolvers\RepositoryPreviewResolver;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's preview of the chosen repository, as the setup's: choose its
 * branch and confirm to clone it.
 */
#[TypeScript]
#[StepComponent('components/setups/GithubRepositoryPreviewStep')]
final class GithubRepositoryPreviewDialog extends GithubStepDialog
{
    #[Hidden, FromContainer(RepositoryPreviewResolver::class)]
    public RepositoryPreviewResolver $previews;

    /**
     * The repository, its default branch and the commit at its tip, once a worker read them.
     *
     * @var LiveProp|Option<RepositoryPreviewData>
     */
    #[Computed]
    public LiveProp|Option $preview {
        get => DataResolver::liveReadWithLateEvents($this->previews->preview(...), $this->previews->events(...));
    }

    /**
     * The branches to choose from, with the texts of the field.
     */
    #[Computed]
    public LiveProp|BranchPickerData $branchPicker {
        get => DataResolver::liveReadWithLateEvents($this->previews->branchPicker(...), $this->previews->events(...));
    }

    /**
     * Where the confirmed repository is posted to be cloned.
     */
    #[Computed]
    public string $confirmHref {
        get => route('setup.connect.github.repositories.store');
    }

    /**
     * Where the step goes once the clone started.
     */
    #[Computed]
    public NextStepData $connectingStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubConnectingDialog::class));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return RepositoryPreviewData::titleOf($this->previews->repository());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return BranchPickerData::line();
    }

    /**
     * The way back is the repositories.
     */
    #[Override]
    protected function stepBack(): DialogReferenceData
    {
        return DialogReferenceData::to(GithubRepositoriesDialog::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepPrimary(): Option
    {
        return new Some(RepositoryPreviewData::confirmAction());
    }
}
