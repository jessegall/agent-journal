<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconStatus;

/**
 * How far an account is from being read: waiting to connect, connected under a file that changed, connected without
 * reads, waiting for its reads to be approved, or ready to read.
 */
enum IntegrationReadiness: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Changed = 'changed';
    case Connected = 'connected';
    case ApprovalNeeded = 'approval_needed';
    case Ready = 'ready';

    /**
     * How far the account is, as a user reads it.
     */
    public function label(): string
    {
        return __("integrations.readiness.{$this->value}");
    }

    /**
     * The state the account's icon shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Waiting, self::Changed, self::ApprovalNeeded => IconStatus::Waiting,
            self::Connected, self::Ready => IconStatus::Open,
        };
    }
}
