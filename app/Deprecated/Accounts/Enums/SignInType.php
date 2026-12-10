<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether a sign-in makes a new account or signs an existing one in again.
 *
 * @deprecated
 */
#[TypeScript]
enum SignInType: string
{
    case NewAccount = 'new_account';
    case SignInAgain = 'sign_in_again';

    /**
     * The type of a sign-in for the saved account, or for a new one when there is none.
     */
    public static function forAccount(string|null $accountId = null): self
    {
        if ($accountId === null) {
            return self::NewAccount;
        }

        return self::SignInAgain;
    }
}
