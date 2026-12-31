<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Live\LateOptionalValue;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\RepositoryCheckData;
use Domain\Integrations\Data\RepositoryPickData;
use Domain\Integrations\Data\RepositoryListingData;
use Domain\Integrations\Data\RepositoryPickerData;
use Domain\Integrations\Http\Requests\SetupConnectGithubRepositoriesRequest;
use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's repository picker: the repositories the account reads, searched by name; choosing one checks access to
 * it and goes on.
 */
#[TypeScript]
#[PageRequest(SetupConnectGithubRepositoriesRequest::class)]
#[Route('/setup/github/repositories', 'setup.connect.github.repositories')]
final class GithubRepositoriesSetupPage extends SetupStepPageLayout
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
            NextStepData::at(route('setup.connect.github.token')),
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
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/GithubRepositories';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return RepositoryPickerData::title();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return RepositoryPickerData::lineOf($this->setup->connectedAccount());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github'));
    }

    /**
     * The access check, going on to the stage after this one.
     */
    private function checkNow(): RepositoryCheckData
    {
        return $this->setup->check(NextStepData::at($this->stageAfter()));
    }
}
