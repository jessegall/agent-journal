<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Commands\BindAgentContainer\BindAgentContainerCommand;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Enums\ActionDirection;
use App\Drivers\Routines\Actions\Data\BindAgentContainer;
use App\Drivers\Routines\TurnStartCommandBus;
use App\Sessions\SessionDriverLock;

final readonly class HandleBindAgentContainer
{
    public function __construct(private SessionDriverLock $locks, private TurnStartCommandBus $commands) {}

    public function run(BindAgentContainer $action, ActionIdentity $identity): ActionResult
    {
        $command = new BindAgentContainerCommand($action->turn->sessionId, $action->turn->turnId, $action->container->id);

        $bound = $this->locks->within(
            $action->turn->sessionId,
            fn () => $this->commands->decide($command, $identity),
        );

        $creator = $action->container->createdBy;

        if ($this->hasBoundCreator($bound, $creator)) {
            return ActionResult::discharging(true, new ActionIdentity($creator, ActionDirection::Forward));
        }

        return ActionResult::returned($bound);
    }

    /** @phpstan-assert-if-true !=null $creator */
    private function hasBoundCreator(bool $isBound, string|null $creator = null): bool
    {
        return $isBound && $creator !== null;
    }
}
