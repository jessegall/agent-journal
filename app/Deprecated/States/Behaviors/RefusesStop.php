<?php

declare(strict_types=1);

namespace App\Deprecated\States\Behaviors;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Closure;
use App\Deprecated\States\Behaviors\Behaviour;

/**
 * @deprecated
 */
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
        if (($this->releases)($input)) {
            return StateReplyDecision::delegate();
        }

        return StateReplyDecision::deny($this->reminder);
    }
}
