<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Engine\Setups\SetupRegistry;
use App\Http\Enums\Icon;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses how to connect to GitHub: run one command where the GitHub CLI is signed in, or paste
 * a personal access token.
 */
#[TypeScript]
final class GithubSetupPage extends SetupStepPageLayout
{
    /**
     * The card that shows the command for the GitHub CLI.
     */
    public const string COMMAND = 'command';

    /**
     * The card that takes a personal access token.
     */
    public const string TOKEN = 'token';

    public string $skipLabel = 'Skip';

    /**
     * Where the command card starts the account that waits for the command.
     */
    #[Computed]
    public string $commandHref {
        get => route('setup.github.account.store');
    }

    /**
     * Where the token card goes.
     */
    #[Computed]
    public string $tokenHref {
        get => route('setup.github.token');
    }

    /**
     * Where Back goes: the ways to connect a project.
     */
    #[Computed]
    public string $backHref {
        get => route('setup.connect');
    }

    /**
     * Where Skip posts its skip of the welcome setup.
     */
    #[Computed]
    public string $skipHref {
        get => route('setups.update', SetupRegistry::WELCOME);
    }

    /**
     * The step under the Integrations domain's setup pages.
     */
    public function component(): string
    {
        return 'setups/Github';
    }

    protected function title(): string
    {
        return 'Connect to GitHub';
    }

    protected function line(): string
    {
        return 'Choose how to connect.';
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

    protected function options(): array
    {
        return [
            SetupOptionData::from([
                'choice' => self::COMMAND,
                'icon' => Icon::Terminal,
                'title' => 'GitHub CLI on your machine',
                'line' => 'Run one command on your machine.',
            ]),
            SetupOptionData::from([
                'choice' => self::TOKEN,
                'icon' => Icon::Github,
                'title' => 'Personal access token',
                'line' => 'Paste a token from GitHub.',
            ]),
        ];
    }
}
