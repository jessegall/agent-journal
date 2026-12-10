<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Setups\SetupStepPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use App\Deprecated\Http\Pages\Setups\Resolvers\GithubAccountDataResolver;
use App\Deprecated\Projects\Data\RepositoryAccountData;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that starts a project from a GitHub repository: the owner connects GitHub if needed, picks a repository and
 * the journal clones it into a new project.
 *
 * @deprecated
 */
#[TypeScript]
final class RepositoryPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Repository';

    public string $cloneLabel;

    public string $commandChoice;

    #[DataResolver(GithubAccountDataResolver::class, invalidatedBy: [PageData::Accounts])]
    public LiveProp|RepositoryAccountData $githubAccount;

    #[Hidden, FromContainer(GithubAccountDataResolver::class)]
    public GithubAccountDataResolver $accountReader;

    public function __construct()
    {
        $this->cloneLabel = 'Clone repository';
        $this->commandChoice = 'cli';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        if ($this->isAccountConnected()) {
            return 'Choose a repository';
        }

        return 'Connect to GitHub';
    }

    protected function line(): string
    {
        $login = $this->accountReader->resolve()->login;

        if ($this->isLoginText($login)) {
            return "Signed in as {$login}";
        }

        return 'Choose how to connect.';
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back', 'back');
    }

    /** @phpstan-assert-if-true string $login */
    private function isLoginText(mixed $login): bool
    {
        return is_string($login);
    }

    private function isAccountConnected(): bool
    {
        return (bool) ($this->accountReader->resolve()->isConnected);
    }
}
