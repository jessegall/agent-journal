<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\View\Accounts\AccountsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Accounts page, rendered from its page object.
 */
final readonly class AccountsController
{
    public const string PAGE = 'accounts/Accounts';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, AccountsPage::from());
    }
}
