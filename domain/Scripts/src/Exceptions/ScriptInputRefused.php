<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use RuntimeException;

/** A script's command definition, template content or rehearsal input is invalid. 
 * @deprecated
 */
final class ScriptInputRefused extends RuntimeException implements CommandRefusal
{
    public static function templateCommandConflict(string $name): self
    {
        return new self("The draft and template define different commands named {$name}.");
    }

    public static function invalidScenario(): self
    {
        return new self('Use a recorded hook or an exported event in each rehearsal step.');
    }

    public static function invalidCommand(string $key): self
    {
        return new self("The command definition {$key} is invalid.");
    }
}
