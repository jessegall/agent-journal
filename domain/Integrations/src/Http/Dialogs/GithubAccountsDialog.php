<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Enums\Icon;
use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Integrations\Events\IntegrationAccountEvent;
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
#[StepComponent('components/setups/GithubAccountsStep')]
final class GithubAccountsDialog extends GithubStepDialog
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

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
    protected function stepLine(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function layoutSignals(): array
    {
        return [IntegrationAccountEvent::class];
    }

    /**
     * A card per connected GitHub account of the viewer, then the card that connects another one.
     */
    #[Override]
    protected function stepOptions(): array
    {
        $accounts = IntegrationAccount::query()
            ->connectedToGithub($this->current->actor())
            ->newestNumberFirst()
            ->get()
            ->all();

        $connect = DialogReferenceData::to(GithubProjectDialog::class);
        $connectTitle = __('integrations.pages.add_project.github_accounts.connect_title');
        $connectLine = __('integrations.pages.add_project.github_accounts.connect_line');

        return [
            ...array_map(self::accountOptionOf(...), $accounts),
            SetupOptionData::opening($connect, 'connect', Icon::Add, $connectTitle, $connectLine),
        ];
    }

    /**
     * The card that goes on to the account's repositories: its name, with its login under it.
     */
    private static function accountOptionOf(IntegrationAccount $account): SetupOptionData
    {
        $line = __('integrations.pages.add_project.github_accounts.account_line', [
            'login' => $account->connectedLogin(),
        ]);

        return SetupOptionData::forChoice($account->id, Icon::Github, $account->shortName(), $line);
    }
}
