<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Pages\Accounts\AccountsPage;

/**
 * The Accounts page: its page object, which keeps its accounts and the one shown current while it is open.
 */
final readonly class AccountsController
{
    public const string PAGE = AccountsPage::COMPONENT;

    public function __invoke(): AccountsPage
    {
        return AccountsPage::from();
    }
}
