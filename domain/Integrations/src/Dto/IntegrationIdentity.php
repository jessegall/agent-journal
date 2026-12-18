<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;

/**
 * Who a service says a token belongs to: the account's id there and the name it signs in with.
 */
final class IntegrationIdentity extends JournalDto
{
    public function __construct(
        #[ExternalId('the service')]
        public readonly string $remoteId,
        public readonly string $login,
    ) {}
}
