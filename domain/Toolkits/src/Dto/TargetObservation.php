<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\BuildTargetData;

/**
 * What Docker showed of a driver's target, outside any transaction, with the catalogue release it was seen under.
 */
final class TargetObservation extends JournalDto
{
    public function __construct(
        public readonly string $generation,
        public readonly BuildTargetData $target,
    ) {}
}
