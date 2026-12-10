<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup;

use App\Deprecated\Http\Layouts\Setups\AccountSetupPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use App\Deprecated\Http\Requests\Accounts\Setup\CreateFirstAccountRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The account's third step: the password, then Create account makes the account and signs it in.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountPasswordPage extends AccountSetupPageLayout
{
    public const string COMPONENT = 'account/Password';

    public string $passwordLabel;

    public string $passwordHint;

    public string $creatingLabel;

    public function __construct()
    {
        $this->passwordLabel = 'Password';
        $this->passwordHint = CreateFirstAccountRequest::PASSWORD_HINT;
        $this->creatingLabel = 'Creating your account';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Choose a password';
    }

    protected function line(): string
    {
        return "You'll sign in with it and your email.";
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back');
    }

    protected function primary(): SetupActionData
    {
        return new SetupActionData('Create account');
    }

    protected function stage(): int
    {
        return 3;
    }
}
