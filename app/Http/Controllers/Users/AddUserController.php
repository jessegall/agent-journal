<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Requests\AddUserRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Adds a user from the Users section of the settings, where the link they join with then stands.
 */
final readonly class AddUserController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(AddUserRequest $request): RedirectResponse
    {
        $user = $this->commands->dispatch($request->command());

        return $this->responder->backWithNotice(__('core.controllers.users.added', ['name' => $user->name]));
    }
}
