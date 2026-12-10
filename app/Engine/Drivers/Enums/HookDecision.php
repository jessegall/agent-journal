<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * What the journal answers a hook call.
 */
enum HookDecision: string
{
    case Allow = 'allow';
    case Deny = 'deny';
    case Neutral = 'neutral';
}
