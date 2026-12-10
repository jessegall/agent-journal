<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Login\BackupCodeChallengePage;
use Inertia\Response;

/**
 * The step of signing in that takes a backup code in place of the app's code.
 * Without a sign-in waiting for its code, it leads to sign-in again.
 *
 * @deprecated
 */
final readonly class BackupCodeChallengeController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(BackupCodeChallengePage::class);
    }
}
