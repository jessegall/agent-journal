<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\Route;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's step that connects GitHub with a personal access token pasted from GitHub.
 */
#[TypeScript]
#[Route('/setup/github/token', 'setup.connect.github.token')]
final class GithubTokenSetupPage extends SetupStepPageLayout
{
    #[Computed]
    public string $tokenLabel {
        get => __('integrations.pages.setups.github_token.token_label');
    }

    #[Computed]
    public string $tokenHint {
        get => __('integrations.pages.setups.github_token.token_hint');
    }

    #[Computed]
    public string $connectingLabel {
        get => __('integrations.pages.setups.github_token.connecting_label');
    }

    /**
     * Where the token is posted.
     */
    #[Computed]
    public string $connectHref {
        get => route('setup.connect.github.account.store');
    }

    #[Override]
    public function component(): string
    {
        return 'setups/GithubToken';
    }

    #[Override]
    protected function title(): string
    {
        return __('integrations.pages.setups.github_token.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('integrations.pages.setups.github_token.line');
    }

    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.connect.github'));
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('integrations.pages.setups.github_token.primary.label')]));
    }
}
