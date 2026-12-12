<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Requests\Setup\ConfirmTwoStepRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

final readonly class ConfirmTwoStepController
{
    private const string WRONG_CODE = "That code didn't work. Try the newest one from the app.";

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private TwoFactorAuthenticationProvider $provider,
        private Redirector $redirect,
    ) {}

    /**
     * Turns two-step sign-in on with the code the app shows, and shows the backup codes; refuses a code that does not
     * match.
     */
    public function __invoke(ConfirmTwoStepRequest $request): RedirectResponse
    {
        $user = User::ofActor($this->current->actor());
        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        if (! $this->provider->verify($secret, $request->code())) {
            throw ValidationException::withMessages(['code' => self::WRONG_CODE]);
        }

        $this->commands->dispatch(new ConfirmTwoStepCommand());

        return $this->redirect->route('setup.codes');
    }
}
