<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use RuntimeException;

final class ProjectCommandFailed extends RuntimeException
{
    /**
     * @param  list<string>  $command
     * @return self
     */
    public static function notStarted(array $command): self
    {
        return new self('Could not start '.implode(' ', $command));
    }

    /**
     * @param  list<string>  $command
     * @param  string  $errors
     * @return self
     */
    public static function failed(array $command, string $errors): self
    {
        return new self(implode(' ', $command)." failed:\n{$errors}");
    }
}
