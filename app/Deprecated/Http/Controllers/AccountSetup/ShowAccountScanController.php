<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\AccountSetup;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountScanPage;
use Inertia\Response;

/**
 * The code an authenticator app scans to turn on two-step sign-in; before Turn it on made its key, the offer instead.
 *
 * @deprecated
 */
final readonly class ShowAccountScanController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountScanPage::class);
    }
}
