<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Enums\Icon;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Screens\Attributes\Route;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses how to connect to GitHub: run one command where the GitHub CLI is signed in, or paste
 * a personal access token.
 */
#[TypeScript]
#[Route('/setup/github', 'setup.connect.github', [RecordSetupStep::class])]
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

    /**
     * Where the command card starts the account that waits for the command.
     */
    #[Computed]
    public string $commandHref {
        get => route('setup.connect.github.account.store');
    }

    /**
     * Where the token card goes.
     */
    #[Computed]
    public string $tokenHref {
        get => route('setup.connect.github.token');
    }

    #[Override]
    public function component(): string
    {
        return 'setups/Github';
    }

    #[Override]
    protected function title(): string
    {
        return __('integrations.pages.setups.github.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('integrations.pages.setups.github.line');
    }

    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    #[Override]
    protected function options(): array
    {
        return [
            SetupOptionData::from([
                'choice' => self::COMMAND,
                'icon' => Icon::Terminal,
                'title' => __('integrations.pages.setups.github.options.title.github_cli_on'),
                'line' => __('integrations.pages.setups.github.options.line.run_one_command'),
            ]),
            SetupOptionData::from([
                'choice' => self::TOKEN,
                'icon' => Icon::Github,
                'title' => __('integrations.pages.setups.github.options.title.personal_access_token'),
                'line' => __('integrations.pages.setups.github.options.line.paste_a_token'),
            ]),
        ];
    }
}
