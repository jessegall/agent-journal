<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Commands\ConfirmTurnStart\ConfirmTurnStartCommand;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Drivers\Routines\Actions\Data\ConfirmTurnStart;
use App\Drivers\Routines\TurnStartCommandBus;
use App\Sessions\SessionDriverLock;

final readonly class HandleConfirmTurnStart
{
    public function __construct(private TurnStartCommandBus $commands, private SessionDriverLock $locks) {}

    public function run(ConfirmTurnStart $action, ActionIdentity $identity): ActionResult
    {
        $command = new ConfirmTurnStartCommand($action->turn->sessionId, $action->turn->turnId, $action->container->id);

        $confirmed = $this->locks->within(
            $action->turn->sessionId,
            fn () => $this->commands->decide($command, $identity),
        );

        return ActionResult::returned($confirmed);
    }
}
