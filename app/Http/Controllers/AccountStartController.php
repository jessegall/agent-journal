<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\View\Accounts\AccountStartPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The account one start ran with, rendered from its page object.
 */
final readonly class AccountStartController
{
    public const string PAGE = 'accounts/AccountStart';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(string $session): Response
    {
        return $this->inertia->render(self::PAGE, AccountStartPage::from(['sessionId' => $session]));
    }
}
