<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Web;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Login\AppCodeChallengePage;
use Inertia\Response;

/**
 * The step of signing in that asks for the authenticator app's code.
 * Without a sign-in waiting for its code, it leads to sign-in again.
 *
 * @deprecated
 */
final readonly class AppCodeChallengeController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AppCodeChallengePage::class);
    }
}
