<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Requests\AddUserRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Adds a user, and goes on to the step with the link they join with.
 */
final readonly class AddUserController
{
    public function __construct(private CommandBus $commands) {}

    public function __invoke(AddUserRequest $request): RedirectResponse
    {
        $user = $this->commands->dispatch($request->command());

        return $request->redirectToNext($user->id);
    }
}
