<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Accounts\Setup\AccountTwoStepPage;
use Inertia\Response;

/**
 * Setup's offer to turn on two-step sign-in for the account just made.
 *
 * @deprecated
 */
final readonly class ShowAccountTwoStepController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountTwoStepPage::class);
    }
}
