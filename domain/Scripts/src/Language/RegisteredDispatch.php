<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\DispatchableCommand;
use Override;

/**
 * A command a script may run, with its group, such as Journal.Inboxes.Commands.
 */
final readonly class RegisteredDispatch extends GroupedName
{
    public function __construct(public DispatchableCommand $command)
    {
        parent::__construct(WordOf::of($command));
    }

    #[Override]
    protected function section(): string
    {
        return 'Commands';
    }
}
