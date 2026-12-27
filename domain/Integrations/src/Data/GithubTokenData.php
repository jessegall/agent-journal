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
    private const string NEW_LIMITED_TOKEN = 'https://github.com/settings/personal-access-tokens/new';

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

    /**
     * The page of GitHub that makes a token for some repositories alone, with the rights filled in.
     */
    #[Computed]
    public string $limitHref {
        get => self::NEW_LIMITED_TOKEN.'?'.http_build_query([
            'name' => __('integrations.pages.setups.github_token.limit_name'),
            'contents' => 'write',
            'pull_requests' => 'write',
            'issues' => 'write',
        ]);
    }

    #[Computed]
    public string $limitLabel {
        get => __('integrations.pages.setups.github_token.limit_label');
    }

    #[Computed]
    public string $limitHint {
        get => __('integrations.pages.setups.github_token.limit_hint');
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
