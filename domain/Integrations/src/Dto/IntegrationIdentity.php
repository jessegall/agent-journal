<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * Who a service says a token belongs to: the account's id there and the name it signs in with.
 */
final class IntegrationIdentity extends JournalDto
{
    public function __construct(
        public readonly string $remoteId,
        public readonly string $login,
    ) {}
}
