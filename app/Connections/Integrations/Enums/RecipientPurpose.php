<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * What the journal sends to a recipient of an integration: each purpose is approved and pinned on its own.
 */
enum RecipientPurpose: string
{
    case Authorize = 'authorize';
    case Token = 'token';
    case Revoke = 'revoke';
    case Identity = 'identity';
    case Action = 'action';
    case Git = 'git';
}
