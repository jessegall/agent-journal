<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Engine\Actors\Commands\JoinAsUser\JoinAsUserCommand;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Requests\ChoosePasswordRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Lets an added user in with the password they chose on the page of their link, and signs them in.
 */
final readonly class JoinAsUserController
{
    public function __construct(
        private CommandBus $commands,
        private StatefulGuard $guard,
        private Redirector $redirect,
    ) {}

    public function __invoke(ChoosePasswordRequest $request, User $user): RedirectResponse
    {
        $this->guard->login($this->commands->dispatch(new JoinAsUserCommand($user->id, $request->password())));

        $request->session()->regenerate();

        return $this->redirect->to('/');
    }
}
