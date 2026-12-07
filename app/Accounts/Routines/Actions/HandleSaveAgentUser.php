<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\AgentUserService;
use App\Accounts\Routines\Actions\Data\SaveAgentUser;
use App\Bus\Routines\ActionResult;

final readonly class HandleSaveAgentUser
{
    public function __construct(private AgentUserService $users) {}

    public function run(SaveAgentUser $action): ActionResult
    {
        $this->users->remember($action->ownerId);

        return ActionResult::returned($action->ownerId);
    }
}
