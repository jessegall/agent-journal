<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Exceptions;

use InvalidArgumentException;

/**
 * A folder inside a workspace that would leave it: absolute, empty, with a step up or an empty or current part.
 *
 * @deprecated
 */
final class WorkspacePathRefused extends InvalidArgumentException
{
    public static function leaving(string $path): self
    {
        return new self("The folder {$path} does not stay inside its workspace.");
    }
}
