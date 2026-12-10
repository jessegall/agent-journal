<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup;

use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first page anyone sees on a journal with no account: a greeting and the way into making the account.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountWelcomePage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/Welcome';

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Welcome to your journal';
    }

    protected function line(): string
    {
        return "Let's set up your account.";
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Get started');
    }

    protected function isCentred(): bool
    {
        return true;
    }
}
