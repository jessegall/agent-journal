<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Pages\Setups\Data\SetupActionData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that connects GitHub with a pasted personal access token, in the setup and in the add project dialog: the
 * texts of its fields.
 */
#[TypeScript]
final class GithubTokenData extends JournalData
{
    #[Computed]
    public string $nameLabel {
        get => __('integrations.pages.setups.github_token.name_label');
    }

    #[Computed]
    public string $nameHint {
        get => __('integrations.pages.setups.github_token.name_hint');
    }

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
     * The step's title.
     */
    public static function title(): string
    {
        return __('integrations.pages.setups.github_token.title');
    }

    /**
     * The line under the step's title.
     */
    public static function line(): string
    {
        return __('integrations.pages.setups.github_token.line');
    }

    /**
     * The button that connects the token.
     */
    public static function primary(): SetupActionData
    {
        return SetupActionData::from(['label' => __('integrations.pages.setups.github_token.primary.label')]);
    }
}
