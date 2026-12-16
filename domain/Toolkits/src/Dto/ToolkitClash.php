<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;

/**
 * A command name a toolkit gives that another one on the same image gives too, as another program.
 */
final class ToolkitClash extends JournalDto
{
    public function __construct(public readonly string $command, public readonly string $rivalName) {}
}
