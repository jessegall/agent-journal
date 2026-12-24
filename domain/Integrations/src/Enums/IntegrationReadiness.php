<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\IconStatus;

/**
 * How far a service is from being read: without any account, waiting to connect, connected under a file that changed,
 * connected without reads, waiting for its reads to be approved, ready to read, or turned down by its service until its
 * owner signs in again.
 */
enum IntegrationReadiness: string
{
    use ComparesSelf;

    case Missing = 'missing';
    case Waiting = 'waiting';
    case Changed = 'changed';
    case Connected = 'connected';
    case ApprovalNeeded = 'approval_needed';
    case Ready = 'ready';
    case SignInRefused = 'sign_in_refused';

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
            self::Missing,
            self::Waiting,
            self::Changed,
            self::ApprovalNeeded,
            self::SignInRefused => IconStatus::Waiting,
            self::Connected, self::Ready => IconStatus::Open,
        };
    }
}
