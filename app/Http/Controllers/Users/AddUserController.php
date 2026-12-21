<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Requests\AddUserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Adds a user from the Users page, whose dialog then shows the link they join with.
 */
final readonly class AddUserController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    public function __invoke(AddUserRequest $request): RedirectResponse
    {
        $this->commands->dispatch($request->command());

        return $this->redirect->back();
    }
}
