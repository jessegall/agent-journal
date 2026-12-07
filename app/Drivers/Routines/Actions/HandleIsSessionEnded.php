<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\ActionResult;
use App\Drivers\Routines\Actions\Data\SessionEndCheck;
use App\Drivers\Routines\WorkContainerPreparation;

final readonly class HandleIsSessionEnded
{
    public function __construct(private WorkContainerPreparation $preparation) {}

    public function run(SessionEndCheck $action): ActionResult
    {
        $hasEnded = $this->preparation->read($action->session)
            ->map(static fn (AgentSession $session) => $session->hasEnded())
            ->getOrElse(true);

        return ActionResult::returned($hasEnded);
    }
}
