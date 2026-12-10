<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Drivers\Hooks\DriverReply;
use App\States\HookReply;
use Closure;

/**
 * One native hook call after the adapter read it: either a call the journal answers, or one it lets through untouched.
 *
 * @deprecated
 */
interface DriverCall
{
    /**
     * Whether the call is answered by walking the agent's stack.
     */
    public function walksStack(): bool;

    /**
     * @param  Closure(HookInput, Closure(HookReply, AgentTextRenderer): DriverReply): DriverReply  $replyByJournal
     */
    public function replyWith(Closure $replyByJournal): DriverReply;
}
