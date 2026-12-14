<?php

declare(strict_types=1);

namespace App\Engine\Projects\Dtos;

use App\Engine\Data\JournalDto;

/**
 * A file or folder at the top of a folder, with the size of all it holds.
 */
final class FolderEntry extends JournalDto
{
    public function __construct(public readonly string $name, public readonly int $bytes) {}

    /**
     * The entry the script printed: its bytes, then its name.
     */
    public static function fromString(string $line): self
    {
        [$bytes, $name] = explode(' ', $line, 2);

        return new self($name, (int) $bytes);
    }
}
