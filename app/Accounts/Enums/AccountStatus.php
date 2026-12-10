<?php

declare(strict_types=1);

namespace App\Accounts\Enums;

use App\Sessions\Enums\StartUnavailableReason;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a saved account stands: signed in, waiting for its owner to sign in again, being removed, or removed with its
 * label kept for the starts that used it.
 *
 * @deprecated
 */
#[TypeScript]
enum AccountStatus: string
{
    case Authenticated = 'authenticated';
    case Unauthenticated = 'unauthenticated';
    case Removing = 'removing';
    case Removed = 'removed';

    public function canStart(): bool
    {
        return $this === self::Authenticated;
    }
}
