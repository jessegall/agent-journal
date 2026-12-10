<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\AccountSetup;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountEmailPage;
use Inertia\Response;

/**
 * Setup's step that asks for the email the account signs in with.
 *
 * @deprecated
 */
final readonly class ShowAccountEmailController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountEmailPage::class);
    }
}
