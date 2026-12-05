<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Accounts\AccountRenewalPage;
use App\Http\Pages\Accounts\AccountShowPage;
use App\Http\Pages\Accounts\AccountsIndexPage;
use App\Http\Pages\Accounts\AccountsNewPage;

/**
 * The Accounts pages: the list alone, the add-account sign-in, an account signed in again, and one account.
 */
final readonly class AccountsController
{
    public function index(): AccountsIndexPage
    {
        return AccountsIndexPage::from();
    }

    public function new(): AccountsNewPage
    {
        return AccountsNewPage::from();
    }

    public function renewal(): AccountRenewalPage
    {
        return AccountRenewalPage::from();
    }

    public function account(): AccountShowPage
    {
        return AccountShowPage::from();
    }
}
