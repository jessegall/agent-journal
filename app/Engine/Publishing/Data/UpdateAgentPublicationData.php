<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Data;

use App\Engine\Data\JournalData;

/**
 * Why the delivery an agent's files were requested for failed.
 */
final class UpdateAgentPublicationData extends JournalData
{
    public function __construct(
        public readonly int $requestNumber,
        public readonly string $deliveryFailure,
    ) {}
}
