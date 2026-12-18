<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Override;

/**
 * A hook of an agent a script can wait for: its values come from the hook call alone.
 */
abstract readonly class HookTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return [
            'Agent',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return new Some($this->values()::from($occurrence));
    }
}
