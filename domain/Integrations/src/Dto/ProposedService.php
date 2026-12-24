<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Data\ServiceReadingData;

/**
 * What was read of the spec of an agent: the service with the actions it can offer, and those that were left out.
 */
final class ProposedService extends JournalDto
{
    /**
     * @param  ServiceReadingData  $reading
     * @param  list<LeftOutAction>  $leftOut
     */
    public function __construct(
        public readonly ServiceReadingData $reading,
        public readonly array $leftOut,
    ) {}
}
