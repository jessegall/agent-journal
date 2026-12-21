<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Engine\Actors\Commands\ChangeUserRole\ChangeUserRoleCommand;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Makes a user an owner, or no owner any more.
 */
final readonly class ChangeUserRoleController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(Request $request, User $user): RedirectResponse
    {
        $this->commands->dispatch(new ChangeUserRoleCommand($user->id, $request->boolean('owner')));

        return $this->responder->backWithNotice(__('core.controllers.users.role_changed', ['name' => $user->name]));
    }
}
