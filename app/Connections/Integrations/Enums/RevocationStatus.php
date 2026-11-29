<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * Where the provider-side revocation of one sealed bundle stands: pending until the provider confirmed it.
 */
enum RevocationStatus: string
{
    case Pending = 'pending';
    case Revoked = 'revoked';
}
