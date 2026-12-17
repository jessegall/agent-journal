<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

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
     * What the account's reads are, as a person reads it; none while the service declares no reads.
     */
    public function readsLine(): string
    {
        return __("integrations.readiness.{$this->value}");
    }
}
