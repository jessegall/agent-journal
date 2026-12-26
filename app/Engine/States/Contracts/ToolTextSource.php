<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

/**
 * A state whose rules hold texts the agent reads once: it lets go of each text the agent has.
 */
interface ToolTextSource extends ToolRuleSource
{
    /**
     * Lets go of the texts the agent has, with the states and commands that follow from it.
     *
     * @param  list<string>  $keys  of the texts, as the rules named them
     * @return iterable<mixed>
     */
    public function releaseTexts(array $keys): iterable;
}
