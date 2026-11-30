<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;
use App\Connections\Integrations\Enums\RevocationStatus;

/**
 * The provider-side cleanup of one of an account's bundles was queued, postponed or confirmed, after the change was
 * saved; it carries ids and the status only.
 */
final readonly class IntegrationRevocationChanged implements ConnectionEvent, IntegrationEvent
{
    public function __construct(
        public string $revocationId,
        public string $accountId,
        public RevocationStatus $status,
    ) {}
}
