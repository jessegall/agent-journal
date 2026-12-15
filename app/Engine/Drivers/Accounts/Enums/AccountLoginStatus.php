<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a provider login has come: starting its program, waiting for the user, connected, or failed.
 */
#[TypeScript]
enum AccountLoginStatus: string
{
    use ComparesSelf;
    case Starting = 'starting';
    case Waiting = 'waiting';
    case Connected = 'connected';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * Whether the login still runs.
     */
    public function isLive(): bool
    {
        return $this === self::Starting || $this === self::Waiting;
    }
}
