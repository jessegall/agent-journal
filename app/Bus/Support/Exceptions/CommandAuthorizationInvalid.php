<?php

declare(strict_types=1);

namespace App\Bus\Support\Exceptions;

use LogicException;
use Throwable;

/**
 * A command whose declaration does not fit its policy, its subject or its handler; it is refused at registration.
 */
final class CommandAuthorizationInvalid extends LogicException
{
    public static function grantUnsupported(string $command, Throwable $cause): self
    {
        return new self("{$command} declares a grant no registered policy accepts: {$cause->getMessage()}", 0, $cause);
    }

    public static function recordPolicyWithoutRecord(string $command, string $policy): self
    {
        return new self("{$command} declares the record policy {$policy}, so its handler must read one record of its model.");
    }

    public static function recordMethodInvalid(string $command, string $policy, string $model): self
    {
        return new self(sprintf(
            '%s uses %s, whose method for the access on a record must take (Actor, %s) and answer a Response.',
            $command,
            $policy,
            $model,
        ));
    }
}
