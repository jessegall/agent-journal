<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

/**
 * A condition of something an agent is about to do, which it can name to the agent.
 */
interface NamesMoment
{
    /**
     * When it holds, in a few words an agent reads, such as "before you write a .vue file".
     */
    public function momentPrompt(): string;
}
