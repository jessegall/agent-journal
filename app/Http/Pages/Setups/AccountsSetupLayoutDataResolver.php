<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Engine\Drivers\Accounts\Providers\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Providers\CodexAccountProvider;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;

/**
 * The setup frame's configuration on the accounts step: its title, its line, a card for each provider and Connect.
 *
 * @implements PageResolver<SetupStepLayoutData>
 */
final readonly class AccountsSetupLayoutDataResolver implements PageResolver
{
    private const string TITLE = 'Connect an account';

    private const string LINE = 'Agents run on your own Claude or Codex account. Connect one now, or later from Settings.';

    private const string PRIMARY_LABEL = 'Connect';

    /**
     * A form step with a card for Claude and one for Codex.
     */
    public function resolve(): SetupStepLayoutData
    {
        return SetupStepLayoutData::from([
            'title' => self::TITLE,
            'line' => self::LINE,
            'primary' => ['label' => self::PRIMARY_LABEL],
            'options' => [
                [
                    'choice' => ClaudeAccountProvider::KEY,
                    'icon' => Icon::Model,
                    'title' => 'Claude',
                    'line' => 'With a setup token from claude setup-token.',
                ],
                [
                    'choice' => CodexAccountProvider::KEY,
                    'icon' => Icon::Terminal,
                    'title' => 'Codex',
                    'line' => 'With an OpenAI API key.',
                ],
            ],
            'isCentred' => false,
            'isWide' => false,
        ]);
    }
}
