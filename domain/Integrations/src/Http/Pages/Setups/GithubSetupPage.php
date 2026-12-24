<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Http\Requests\SetupConnectGithubRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that chooses how to connect to GitHub: the command for the GitHub CLI, or a personal access token.
 */
#[TypeScript]
#[Route('/setup/github', 'setup.connect.github', [RecordSetupStep::class])]
#[PageRequest(SetupConnectGithubRequest::class)]
final class GithubSetupPage extends SetupStepPageLayout
{
    /**
     * The command.
     */
    public const string COMMAND = 'command';

    /**
     * The token.
     */
    public const string TOKEN = 'token';

    /**
     * Where the command way makes the account that waits for the command.
     */
    #[Computed]
    public ClosureLazy|string $commandHref {
        get => Lazy::closure(fn (): string => route('setup.connect.github.account.store'));
    }

    /**
     * Where the command way shows the command, once the account is made.
     */
    #[Computed]
    public ClosureLazy|NextStepData $commandStep {
        get => Lazy::closure(
            fn (): NextStepData => NextStepData::at(route('setup.connect.github.command', absolute: false)),
        );
    }

    /**
     * Where the token way takes the token.
     */
    #[Computed]
    public ClosureLazy|NextStepData $tokenStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at(route('setup.connect.github.token')));
    }

    /**
     * The card of each way to connect: the command, and the token.
     *
     * @return list<SetupOptionData>
     */
    public static function wayOptions(): array
    {
        $commandTitle = __('integrations.pages.setups.github.options.title.github_cli_on');
        $commandLine = __('integrations.pages.setups.github.options.line.run_one_command');
        $tokenTitle = __('integrations.pages.setups.github.options.title.personal_access_token');
        $tokenLine = __('integrations.pages.setups.github.options.line.paste_a_token');

        return [
            SetupOptionData::forChoice(self::COMMAND, Icon::Terminal, $commandTitle, $commandLine),
            SetupOptionData::forChoice(self::TOKEN, Icon::Github, $tokenTitle, $tokenLine),
        ];
    }

    /**
     * The step's title.
     */
    public static function stepTitle(): string
    {
        return __('integrations.pages.setups.github.title');
    }

    /**
     * The line under the step's title.
     */
    public static function stepLine(): string
    {
        return __('integrations.pages.setups.github.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Github';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return self::stepTitle();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return self::stepLine();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return $this->stageBefore();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function options(): array
    {
        return self::wayOptions();
    }
}
