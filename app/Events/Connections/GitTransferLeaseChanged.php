<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;

/**
 * A private transfer's lease was issued or revoked, after the change was saved; it carries ids only.
 */
final readonly class GitTransferLeaseChanged implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $leaseId, public string $importId, public bool $isRevoked) {}
}
