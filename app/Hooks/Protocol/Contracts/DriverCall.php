<?php

declare(strict_types=1);

namespace App\Hooks\Protocol\Contracts;

use App\Actors\Contracts\AgentTexts;
use App\Hooks\Protocol\DriverReply;
use App\States\HookAnswer;
use App\Support\Inputs\Contracts\HookInput;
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
