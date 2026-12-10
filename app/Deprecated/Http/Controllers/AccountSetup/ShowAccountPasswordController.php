<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\AccountSetup;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountPasswordPage;
use Inertia\Response;

/**
 * Setup's step that asks for the password and makes the account.
 *
 * @deprecated
 */
final readonly class ShowAccountPasswordController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountPasswordPage::class);
    }
}
