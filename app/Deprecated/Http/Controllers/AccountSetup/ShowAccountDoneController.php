<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\AccountSetup;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountDonePage;
use Inertia\Response;

/**
 * The end of the account's steps: the greeting and the way on to connecting a project.
 *
 * @deprecated
 */
final readonly class ShowAccountDoneController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountDonePage::class);
    }
}
