<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;

/**
 * That the owner of an integration allowed all of its changes for one automation, as the integration was then.
 */
final class ServiceAllowance extends JournalDto
{
    /**
     * @param  string  $reference  the record that stands for the integration, as text
     * @param  int  $version  the version of what it offered then
     * @param  string  $allowedBy  the actor who allowed it
     */
    public function __construct(
        public readonly string $reference,
        public readonly int $version,
        public readonly string $allowedBy,
    ) {}
}
