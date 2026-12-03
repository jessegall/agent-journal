<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\View\Accounts\AccountsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Accounts page, rendered from its page object, its accounts and the one shown kept current while it is open.
 */
final readonly class AccountsController
{
    public const string PAGE = 'accounts/Accounts';

    /**
     * What the sign-in service changes while the page is open: an attempt that waits for its answer or ends, an
     * account signed in, checked or removed.
     */
    private const array LIVE = [
        'accounts',
        'reader',
    ];

    public function __construct(private ResponseFactory $inertia, private LivePageProps $live) {}

    public function __invoke(): Response
    {
        $receipts = PageData::SignInReceipts;

        return $this->inertia->render(self::PAGE, $this->live->page(AccountsPage::from(), self::LIVE))
            ->with($receipts->value, $this->live->version($receipts));
    }
}
