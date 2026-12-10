<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;
use Throwable;

/**
 * The attached output of a command run inside a container could not be opened.
 */
final class ExecStreamFailed extends RuntimeException
{
    /**
     * Fails for a run whose output broke off before Docker closed it.
     */
    public static function lost(string $execId, Throwable $cause): self
    {
        return new self("The output of run {$execId} broke off before Docker closed it.", previous: $cause);
    }

    /**
     * Fails for Docker refusing to attach to a run.
     */
    public static function refused(string $execId, string $status): self
    {
        return new self("Docker refused to attach to run {$execId}: {$status}");
    }
}
