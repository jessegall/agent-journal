<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which way a driver's sign-in code travels: the user pastes back the code the provider's page gives, or enters on the
 * provider's page the code the driver shows.
 *
 * @deprecated
 */
#[TypeScript]
enum SignInCodeDirection: string
{
    case PasteBack = 'paste-back';
    case Outgoing = 'outgoing';
}
