<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Http\Pages\Accounts\AccountRenewalPage;
use App\Deprecated\Http\Pages\Accounts\AccountShowPage;
use App\Deprecated\Http\Pages\Accounts\AccountsIndexPage;
use App\Deprecated\Http\Pages\Accounts\AccountsNewPage;
use Inertia\Response;
use App\Deprecated\Http\Controllers\JournalController;

/**
 * The Accounts pages: the list alone, the add-account sign-in, an account signed in again, and one account.
 *
 * @deprecated
 */
final readonly class AccountsController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(AccountsIndexPage::class);
    }

    public function new(): Response
    {
        return $this->renderPage(AccountsNewPage::class);
    }

    public function renewal(): Response
    {
        return $this->renderPage(AccountRenewalPage::class);
    }

    public function account(): Response
    {
        return $this->renderPage(AccountShowPage::class);
    }
}
