<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\AddProject;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Enums\Icon;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Http\Layouts\AddGithubStepPageLayout;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step of adding a project from GitHub that opens when the viewer has a GitHub account connected: a card per
 * account, which goes on to its repositories, and one to connect another account.
 */
#[TypeScript]
#[Route('/projects/add/github/accounts', 'projects.add.github.accounts')]
final class AddGithubAccountsPage extends AddGithubStepPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function bodyPath(): string
    {
        return 'components/setups/GithubStep';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return __('integrations.pages.add_project.github_accounts.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return __('integrations.pages.add_project.github_accounts.line');
    }

    /**
     * A card per connected GitHub account of the viewer, then the card that connects another one.
     */
    #[Override]
    protected function stepOptions(): array
    {
        $actorId = $this->current->actor()->actorId();

        $accounts = IntegrationAccount::query()->forActor($actorId)->forProvider(IntegrationManifestData::GITHUB)
            ->withStatus(IntegrationAccountStatus::Connected)->get()->all();

        $connectHref = route('projects.add.github');
        $connectTitle = __('integrations.pages.add_project.github_accounts.connect_title');
        $connectLine = __('integrations.pages.add_project.github_accounts.connect_line');

        return [
            ...array_map(self::accountOptionOf(...), $accounts),
            SetupOptionData::linkTo($connectHref, 'connect', Icon::Add, $connectTitle, $connectLine),
        ];
    }

    /**
     * The card that goes on to the account's repositories.
     */
    private static function accountOptionOf(IntegrationAccount $account): SetupOptionData
    {
        $href = route('projects.add.github.accounts.choose', ['integration' => $account->id]);
        $title = $account->login->getOrElse(__('integrations.pages.add_project.github_accounts.account_title'));
        $line = __('integrations.pages.add_project.github_accounts.account_line');

        return SetupOptionData::linkTo($href, $account->id, Icon::Github, $title, $line);
    }
}
