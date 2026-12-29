<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;

/**
 * The setup commands of one copy of a project.
 */
final class CopySetup extends JournalDto
{
    public function __construct(
        public readonly string $copyId,
        public readonly string $command,
        public readonly string $name,
    ) {}
}
