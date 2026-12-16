<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Contracts\ScriptCommand;
use Override;

/**
 * A command a script may run, with the group its domain gives it, such as Journal.Inboxes.Commands.
 */
final readonly class RegisteredDispatch extends GroupedName
{
    public function __construct(string $group, public ScriptCommand $command)
    {
        parent::__construct($group);
    }

    #[Override]
    public function key(): string
    {
        return $this->command::key();
    }
}
