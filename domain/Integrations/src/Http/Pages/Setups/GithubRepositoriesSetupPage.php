<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Domain\Integrations\Data\GithubRepositoryData;
use Domain\Integrations\Http\Resolvers\GithubRepositoriesResolver;
use Domain\Integrations\Http\Resolvers\SetupGithubAccountResolver;
use Inertia\DeferProp;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses the GitHub repository to work on: the repositories the account reads, searched by
 * name, each starting its import.
 */
#[TypeScript]
final class GithubRepositoriesSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupGithubAccountResolver::class)]
    public SetupGithubAccountResolver $setup;

    public string $searchLabel = 'Search repositories';

    public string $loadingText = 'Loading repositories';

    public string $noMatchText = 'No repository matches.';

    public string $tryAgainLabel = 'Try again';

    /**
     * The repositories the account reads, read after the page shows, or why GitHub did not list them.
     *
     * @var DeferProp|array{repositories: list<GithubRepositoryData>, failure: string|null}
     */
    #[DataResolver(GithubRepositoriesResolver::class)]
    public DeferProp|array $listing;

    /**
     * Where a chosen repository is posted to start its import.
     */
    #[Computed]
    public string $importHref {
        get => route('setup.github.repositories.store');
    }

    /**
     * Where Back goes: the ways to connect to GitHub.
     */
    #[Computed]
    public string $backHref {
        get => route('setup.github');
    }

    /**
     * The step under the Integrations domain's setup pages.
     */
    public function component(): string
    {
        return 'setups/GithubRepositories';
    }

    protected function title(): string
    {
        return 'Choose a repository';
    }

    protected function line(): string
    {
        $login = $this->setup->account()->login->getOrElse('');

        return "Signed in as {$login}";
    }

    protected function stage(): Option
    {
        return new Some(2);
    }

    protected function stageCount(): int
    {
        return 4;
    }

    protected function back(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Back']));
    }
}
