<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * A file of a message as an agent reads it: only named with how to open it, or with all it holds.
 */
final class FileText extends JournalDto
{
    public function __construct(public readonly string $named, public readonly string $whole) {}
}
