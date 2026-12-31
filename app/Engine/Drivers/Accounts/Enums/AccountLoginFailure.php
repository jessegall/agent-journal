<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a sign-in was refused, for the failures that have words of their own.
 */
#[TypeScript]
enum AccountLoginFailure: string
{
    case WrongCode = 'wrong_code';
    case Expired = 'expired';
}
