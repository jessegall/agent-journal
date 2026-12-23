<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

/**
 * Names agents the journal uses for itself, which no list or total of agents holds and a review of changes shows apart
 * from the user's.
 */
interface InternalAgentSource
{
    /**
     * The ids of those agents' actors.
     *
     * @return list<string>
     */
    public function internalActorIds(): array;
}
