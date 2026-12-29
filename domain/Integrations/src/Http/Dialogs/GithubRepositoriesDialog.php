<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use App\Http\Live\LateOptionalValue;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's repository picker, as the setup's: the repositories the account reads, searched by name;
 * choosing one shows what it would clone.
 */
#[TypeScript]
#[StepComponent('components/setups/GithubRepositoriesStep')]
final class GithubRepositoriesDialog extends GithubStepDialog
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    #[Hidden, FromContainer(GithubRepositoriesResolver::class)]
    public GithubRepositoriesResolver $listed;

    /**
     * The texts of the search and the list.
     */
    #[Computed]
    public ClosureLazy|RepositoryPickerData $picker {
        get => Lazy::closure(static fn (): RepositoryPickerData => RepositoryPickerData::from());
    }

    /**
     * The repositories the account reads, read after the page shows and again once a worker listed them, or why GitHub
     * did not; the note says that the account reads more than are listed.
     *
     * @var LateOptionalValue|array{
     *     repositories: list<AccountRepositoryData>,
     *     isPending: bool,
     *     failure: string|null,
     *     note: string|null,
     * }
     */
    #[Computed]
    public LateOptionalValue|array $listing {
        get => DataResolver::optionalReadWithLateEvents($this->listed->resolve(...), $this->listed->events(...));
    }

    /**
     * Where choosing a repository shows what it would clone.
     */
    #[Computed]
    public NextStepData $previewStep {
        get => NextStepData::opening(DialogReferenceData::to(GithubRepositoryPreviewDialog::class));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return RepositoryPickerData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return RepositoryPickerData::lineOf($this->setup->connectedAccount());
    }

    /**
     * The way back is the choice of the GitHub account.
     */
    #[Override]
    protected function stepBack(): DialogReferenceData
    {
        return DialogReferenceData::to(GithubAccountsDialog::class);
    }
}
