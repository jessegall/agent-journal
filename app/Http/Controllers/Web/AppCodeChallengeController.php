<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Login\AppCodeChallengePage;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;

/**
 * The step of signing in that asks for the authenticator app's code.
 * Without a sign-in waiting for its code, it leads to sign-in again.
 */
final readonly class AppCodeChallengeController extends JournalController
{
    public function __invoke(
        TwoFactorLoginRequest $request,
        PageActionResponder $responses,
    ): Response|RedirectResponse {
        if (! $request->hasChallengedUser()) {
            return $responses->to(route('login'));
        }

        return $this->renderPage(AppCodeChallengePage::class);
    }
}
