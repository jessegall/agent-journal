<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\RegisteredName;
use App\Engine\Scripting\Contracts\ScriptCommand;
use Override;

/**
 * A command a script may run, with the group its domain gives it, such as Journal.Inboxes.Commands.
 */
final readonly class RegisteredDispatch implements RegisteredName
{
    public function __construct(private string $group, public ScriptCommand $command) {}

    #[Override]
    public function group(): string
    {
        return $this->group;
    }

    #[Override]
    public function key(): string
    {
        return $this->command::key();
    }

    #[Override]
    public function name(): string
    {
        return "{$this->group}.{$this->key()}";
    }
}
