<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use Inertia\LiveProp;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\BranchPickerData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Http\Requests\SetupConnectGithubRepositoryPreviewRequest;
use Domain\Integrations\Http\Resolvers\RepositoryPreviewResolver;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's preview of the chosen repository: choose its branch and confirm to clone it.
 */
#[TypeScript]
#[PageRequest(SetupConnectGithubRepositoryPreviewRequest::class)]
#[Route('/setup/github/repositories/preview', 'setup.connect.github.repositories.preview')]
final class GithubRepositoryPreviewSetupPage extends SetupStepPageLayout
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
    public ClosureLazy|string $confirmHref {
        get => Lazy::closure(fn (): string => route('setup.connect.github.repositories.store'));
    }

    /**
     * Where the step goes once the clone started.
     */
    #[Computed]
    public ClosureLazy|NextStepData $connectingStep {
        get => Lazy::closure(
            fn (): NextStepData => NextStepData::at(route('setup.connect.github.connecting', absolute: false)),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/GithubRepositoryPreview';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return RepositoryPreviewData::titleOf($this->previews->repository());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return BranchPickerData::line();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github.repositories'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function primary(): Option
    {
        return new Some(RepositoryPreviewData::confirmAction());
    }
}
