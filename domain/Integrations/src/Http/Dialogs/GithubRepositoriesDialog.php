<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\NextStepData;
use App\Http\Live\LateOptionalValue;
use Domain\Integrations\Data\RepositoryCheckData;
use Domain\Integrations\Data\RepositoryListingData;
use Domain\Integrations\Data\RepositoryPickData;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Illuminate\Http\Request;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's repository picker, as the setup's: the repositories the account reads, searched by name;
 * a press on one checks access to it and goes on to a new chat.
 */
#[TypeScript]
#[StepComponent('components/setups/GithubRepositoriesStep')]
final class GithubRepositoriesDialog extends GithubStepDialog
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    #[Hidden, FromContainer(GithubRepositoriesResolver::class)]
    public GithubRepositoriesResolver $listed;

    #[Hidden, FromContainer(Request::class)]
    public Request $request;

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
     * @var LateOptionalValue|RepositoryListingData
     */
    #[Computed]
    public LateOptionalValue|RepositoryListingData $listing {
        get => DataResolver::optionalReadWithLateEvents($this->listed->resolve(...), $this->listed->events(...));
    }

    /**
     * What a press on a repository does.
     */
    #[Computed]
    public ClosureLazy|RepositoryPickData $picking {
        get => Lazy::closure(static fn (): RepositoryPickData => RepositoryPickData::withTokenAt(
            NextStepData::opening(DialogReferenceData::to(GithubTokenDialog::class)),
        ));
    }

    /**
     * How the access check of the chosen repository stands.
     */
    #[Computed]
    public LiveProp|RepositoryCheckData $check {
        get => DataResolver::liveReadWithLateEvents($this->checkNow(...), $this->setup->checkEvents(...));
    }

    /**
     * The repository the dialog was opened on, chosen as it shows; empty for none.
     */
    #[Computed]
    public ClosureLazy|string $asked {
        get => Lazy::closure(fn (): string => $this->request->string('repository')->toString());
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

    /**
     * The access check, going on to a new chat about the project once it passed.
     */
    private function checkNow(): RepositoryCheckData
    {
        $passed = $this->setup->importedProjectId()
            ->map(static fn (string $id): NextStepData => NextStepData::at(route('projects.new_chat', $id)))
            ->getOrElse(NextStepData::closing());

        return $this->setup->check($passed);
    }
}
