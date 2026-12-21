<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Deletes a user from the Users section of the settings.
 */
final readonly class DeleteUserController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(User $user): RedirectResponse
    {
        $this->commands->dispatch(new DeleteUserCommand($user->id));

        return $this->responder->backWithNotice(__('core.controllers.users.deleted', ['name' => $user->name]));
    }
}
