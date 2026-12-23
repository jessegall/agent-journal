<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Requests\SetupSecurityStoreRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

final readonly class EnableTwoStepController
{
    public function __construct(
        private CurrentActor $current,
        private EnableTwoFactorAuthentication $enable,
        private Redirector $redirect,
    ) {}

    /**
     * Makes the signed-in user's two-step secret and backup codes, and shows the code to scan.
     */
    public function __invoke(SetupSecurityStoreRequest $request): RedirectResponse
    {
        $user = User::ofActor($this->current->actor());

        ($this->enable)($user);

        return $this->redirect->route('setup.scan');
    }
}
