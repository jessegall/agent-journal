<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that connects GitHub with a personal access token pasted from GitHub.
 */
#[TypeScript]
final class GithubTokenSetupPage extends SetupStepPageLayout
{
    public string $tokenLabel = 'Token';

    public string $tokenHint = 'A token with the repo scope, from GitHub > Settings > Developer settings.';

    public string $connectingLabel = 'Connecting';

    /**
     * Where the token is posted.
     */
    #[Computed]
    public string $connectHref {
        get => route('setup.github.account.store');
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
        return 'setups/GithubToken';
    }

    protected function title(): string
    {
        return 'Personal access token';
    }

    protected function line(): string
    {
        return 'Paste a token from GitHub.';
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

    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Connect']));
    }
}
