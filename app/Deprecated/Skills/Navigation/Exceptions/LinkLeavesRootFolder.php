<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Navigation\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A path that leads out of its root folder through a link, or whose file was swapped for another between check and open.
 *
 * @deprecated
 */
final class LinkLeavesRootFolder extends RuntimeException
{
    public static function from(string $path, Throwable|null $cause = null): self
    {
        return new self("{$path} leads out of its root folder through a link, so it is not opened.", 0, $cause);
    }
}
