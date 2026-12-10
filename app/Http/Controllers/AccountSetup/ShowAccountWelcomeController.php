<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Accounts\Setup\AccountWelcomePage;
use Inertia\Response;

/**
 * The first page of a journal with no account: the greeting before setup makes the account.
 *
 * @deprecated
 */
final readonly class ShowAccountWelcomeController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountWelcomePage::class);
    }
}
