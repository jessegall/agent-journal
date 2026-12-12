<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Override;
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
        get => route('setup.connect.github.account.store');
    }

    /**
     * The step under the Integrations domain's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/GithubToken';
    }

    #[Override]
    protected function title(): string
    {
        return 'Personal access token';
    }

    #[Override]
    protected function line(): string
    {
        return 'Paste a token from GitHub.';
    }

    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github'));
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Connect']));
    }
}
