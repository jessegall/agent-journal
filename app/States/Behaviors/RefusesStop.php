<?php

declare(strict_types=1);

namespace App\States\Behaviors;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\StopRequested;
use App\States\Decisions\StateReplyDecision;
use Closure;

final class RefusesStop extends Behaviour
{
    /**
     * @param  Closure(StopRequested): bool  $releases
     */
    public function __construct(private readonly AgentText $reminder, private readonly Closure $releases) {}

    public static function afterRefusal(StopRequested $input): bool
    {
        return $input->stop->isAfterRefusedStop;
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        $isReleased = ($this->releases)($input);

        if ($isReleased) {
            return StateReplyDecision::delegate();
        }

        return StateReplyDecision::deny($this->reminder);
    }
}
