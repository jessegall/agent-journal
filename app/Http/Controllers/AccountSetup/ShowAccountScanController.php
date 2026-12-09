<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Http\Controllers\JournalController;
use App\Http\Pages\AccountSetup\AccountScanPage;
use App\Http\Pages\AccountSetup\Resolvers\SignedInAccountResolver;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * The code an authenticator app scans to turn on two-step sign-in; before Turn it on made its key, the offer instead.
 */
final readonly class ShowAccountScanController extends JournalController
{
    public function __invoke(
        SignedInAccountResolver $account,
        PageActionResponder $responses,
    ): Response|RedirectResponse {
        if (! $account->resolve()->hasTwoFactorKey()) {
            return $responses->to(route('account-setup.two-step'));
        }

        return $this->renderPage(AccountScanPage::class);
    }
}
