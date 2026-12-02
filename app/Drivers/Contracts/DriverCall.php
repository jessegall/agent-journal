<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Actors\Contracts\AgentTexts;
use App\Agents\Contracts\HookInput;
use App\Drivers\Hooks\DriverReply;
use App\States\HookAnswer;
use Closure;

/**
 * One native hook call after the adapter read it: either a call the journal answers, or one it lets through untouched.
 */
interface DriverCall
{
    /**
     * @param  Closure(HookInput, Closure(HookAnswer, AgentTexts): DriverReply): DriverReply  $answerByJournal
     */
    public function replyWith(Closure $answerByJournal): DriverReply;
}
