<?php

declare(strict_types=1);

namespace App\States\Behaviors;

use App\Agents\Data\AgentText;
use App\Agents\Inputs\StopRequested;
use App\States\Decisions\Decision;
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

    public function onStopRequested(StopRequested $input): Decision
    {
        if (($this->releases)($input)) {
            return Decision::delegate();
        }

        return Decision::deny($this->reminder);
    }
}
