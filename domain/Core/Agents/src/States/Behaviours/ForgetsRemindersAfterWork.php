<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Behaviours;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Behaviour;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\States\GoalState;

/**
 * Lets a goal state remind again once the agent did some work.
 */
final class ForgetsRemindersAfterWork extends Behaviour
{
    public function __construct(private readonly GoalState $owner) {}

    /**
     * A tool of the journal, such as one that writes a log line, is no work.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        if ($call->toolType->isNot(ToolType::Journal)) {
            $this->owner->forgetReminders();
        }

        return [];
    }
}
