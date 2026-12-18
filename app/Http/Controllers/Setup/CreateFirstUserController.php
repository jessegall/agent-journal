<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Exceptions\SetupClosed;
use App\Http\Pages\Setups\Data\FirstAccountDraftData;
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
    public function __construct(
        private CommandBus $commands,
        private StatefulGuard $guard,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the first user from the setup's draft and the password, signs them in and offers two-step sign-in, refusing
     * once a user exists.
     */
    public function __invoke(CreateFirstUserRequest $request): RedirectResponse
    {
        self::assertNoUserExists();

        $session = $request->session();
        $draft = FirstAccountDraftData::fromSession($session);

        if (! $draft->isComplete()) {
            return $this->redirect->route('setup.name');
        }

        $this->guard->login($this->createUser($draft, $request->password()));

        FirstAccountDraftData::forgetIn($session);

        return $this->redirect->route('setup.security');
    }

    /**
     * Refuses once a user exists.
     *
     * @throws SetupClosed
     */
    private static function assertNoUserExists(): void
    {
        if (User::query()->exists()) {
            throw SetupClosed::firstUserExists();
        }
    }

    /**
     * Creates the user of the draft with the password.
     */
    private function createUser(FirstAccountDraftData $draft, string $password): User
    {
        $command = new CreateFirstUserCommand(
            $draft->firstName->get(),
            $draft->lastName->get(),
            $draft->email->get(),
            $password,
        );

        return $this->commands->dispatch($command);
    }
}
