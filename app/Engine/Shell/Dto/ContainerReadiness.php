<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;

/**
 * Whether a process can start in the actor's container now, as the launcher found it.
 */
final class ContainerReadiness extends JournalDto
{
    public function __construct(public readonly bool $canStart) {}
}
