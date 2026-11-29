<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * Where one hook run stands: claimed for its fact, sent to the journal's host, or refused with its reason before
 * anything ran.
 */
enum HookRunStatus: string
{
    case Claimed = 'claimed';
    case Sent = 'sent';
    case Refused = 'refused';
}
