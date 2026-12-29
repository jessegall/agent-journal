<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

use App\Engine\Options\Option;
use Laravel\Mcp\Request;

/**
 * A tool that changes something and may ask first; journal_confirm then runs the call with the agent's answer.
 */
interface Confirmable
{
    /**
     * The question for this call; none to go on at once, also for a call the tool will refuse, as of a record the actor
     * may not see.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    public function questionFor(Request $request): Option;
}
