<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Resolvers\SetupGithubAccountResolver;
use App\Projects\Data\RepositoryAccountData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that starts a project from a GitHub repository: the owner connects GitHub if needed, picks a repository and
 * the journal clones it into a new project.
 */
#[TypeScript]
final class RepositoryPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/Repository';

    public string $cloneLabel;

    public string $commandChoice;

    #[Resolver(SetupGithubAccountResolver::class)]
    public RepositoryAccountData $githubAccount;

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
        if ($this->githubAccount->isConnected) {
            return 'Choose a repository';
        }

        return 'Connect to GitHub';
    }

    protected function line(): string
    {
        $login = $this->githubAccount->login;

        if (is_string($login)) {
            return "Signed in as {$login}";
        }

        return 'Choose how to connect.';
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back', 'back');
    }

    protected function liveProps(): array
    {
        return [
            'cursor',
            'layout',
            'githubAccount',
        ];
    }
}
