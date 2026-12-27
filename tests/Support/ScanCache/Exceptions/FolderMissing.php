<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache\Exceptions;

use RuntimeException;

/**
 * Thrown when a rule names a folder or a file the project does not have.
 */
final class FolderMissing extends RuntimeException
{
    /**
     * Nothing stands at the path.
     */
    public static function at(string $path): self
    {
        return new self("Nothing stands at {$path}, so the rule that names it judges nothing. Name where it is now.");
    }
}
