<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * Who a token belongs to and where it lies sealed.
 */
final class SealedIntegrationToken extends JournalDto
{
    public function __construct(
        public readonly IntegrationIdentity $identity,
        public readonly string $reference,
        public readonly KeyDetails $details = new KeyDetails(),
    ) {}
}
