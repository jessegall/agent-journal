<?php

declare(strict_types=1);

namespace Domain\Plugins\Exceptions;

use RuntimeException;

/**
 * Thrown when the files of a staged plugin cannot be moved to the folder that keeps them.
 */
final class PluginFilesNotKept extends RuntimeException
{
    /**
     * The failure to move the staged copy to its folder.
     */
    public static function at(string $folder): self
    {
        return new self("Could not keep the staged plugin files in {$folder}.");
    }
}
