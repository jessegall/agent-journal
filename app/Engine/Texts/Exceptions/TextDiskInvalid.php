<?php

declare(strict_types=1);

namespace App\Engine\Texts\Exceptions;

use LogicException;

/**
 * The disk of the texts is set up as something other than a folder of this server.
 */
final class TextDiskInvalid extends LogicException
{
    /**
     * The disk with the name is no folder of this server.
     */
    public static function forName(string $name): self
    {
        return new self("The disk {$name} must be a folder of this server: check config/filesystems.php.");
    }
}
