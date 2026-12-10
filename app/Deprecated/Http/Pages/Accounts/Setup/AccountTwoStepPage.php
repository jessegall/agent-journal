<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup;

use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account's last step, offered and never forced: turning on two-step sign-in now, or later in Settings.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountTwoStepPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/TwoStep';

    public string $notNowLabel;

    public function __construct()
    {
        $this->notNowLabel = 'Not now';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Want extra security?';
    }

    protected function line(): string
    {
        return 'Two-step sign-in asks for a code from your phone each time you sign in. You can also turn it on later '
            .'in Settings.';
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Turn it on');
    }

    protected function stage(): int
    {
        return 4;
    }
}
