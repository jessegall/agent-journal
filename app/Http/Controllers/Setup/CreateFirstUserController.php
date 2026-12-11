<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Http\Exceptions\SetupClosed;
use App\Http\Requests\CreateFirstUserRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Makes the journal's first user and signs them in; refused once a user exists.
 */
final readonly class CreateFirstUserController
{
    public function __construct(private StatefulGuard $guard, private Redirector $redirect) {}

    /**
     * Creates the first user, signs them in and goes on to the accounts step, refusing once a user exists.
     */
    public function __invoke(CreateFirstUserRequest $request): RedirectResponse
    {
        if (User::query()->exists()) {
            throw SetupClosed::firstUserExists();
        }

        $user = User::createFirst($request->name(), $request->email(), $request->password());
        $this->guard->login($user);

        return $this->redirect->route('setup.accounts');
    }
}
