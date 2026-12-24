<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Enums\Icon;
use Domain\Automation\Enums\ServiceState;

/**
 * An integration an automation can use, and how far it is from being used in the record it stands in.
 */
final class ServiceStanding extends JournalDto
{
    /**
     * @param  string  $reference  the record that stands for the integration, as text
     * @param  string  $name
     * @param  Icon  $icon
     * @param  ServiceState  $state
     * @param  bool  $hasChanges  whether one of its actions does more than read
     * @param  int  $version  the version of what it offers now
     * @param  string  $ownerActorId  the one who manages it
     * @param  string  $href  where its owner signs in and manages it
     */
    public function __construct(
        public readonly string $reference,
        public readonly string $name,
        public readonly Icon $icon,
        public readonly ServiceState $state,
        public readonly bool $hasChanges,
        public readonly int $version,
        public readonly string $ownerActorId,
        public readonly string $href,
    ) {}
}
