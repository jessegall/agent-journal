<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Http\Requests\Setup\ConfirmTwoStepRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

final readonly class ConfirmTwoStepController
{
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
        if (! $this->isMatching($request->code())) {
            throw ValidationException::withMessages([
                'code' => __('core.setup.wrong_code'),
            ]);
        }

        $this->commands->dispatch(new ConfirmTwoStepCommand());

        return $this->redirect->route('setup.codes');
    }

    /**
     * Whether the app of the user shows the code now; never for a user who has not linked an app yet.
     */
    private function isMatching(#[\SensitiveParameter] string $code): bool
    {
        $user = User::ofActor($this->current->actor());

        return Option::fromValue($user->two_factor_secret)
            ->map(Fortify::currentEncrypter()->decrypt(?))
            ->filter($this->provider->verify(?, $code))
            ->isDefined();
    }
}
