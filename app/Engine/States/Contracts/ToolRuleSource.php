<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;

/**
 * A state or behaviour that gives beforehand which tools its agent may use next and what the agent reads with them. What
 * it says holds until its own values change.
 */
interface ToolRuleSource
{
    /**
     * The rules for the next tool of the caller, the first that refuses it on top.
     *
     * @param  ToolCaller  $caller
     * @return iterable<ToolRuleData>
     */
    public function toolRules(ToolCaller $caller): iterable;
}
