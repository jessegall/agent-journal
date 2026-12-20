<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;

/**
 * A text file in a folder on the user's machine as it was read, with its version.
 */
final class FolderFile extends JournalDto
{
    public function __construct(public readonly string $version, public readonly string $text) {}
}
