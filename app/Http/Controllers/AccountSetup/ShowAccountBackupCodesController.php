<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Accounts\Setup\AccountBackupCodesPage;
use Inertia\Response;

/**
 * The backup codes of the two-step sign-in just turned on.
 *
 * @deprecated
 */
final readonly class ShowAccountBackupCodesController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountBackupCodesPage::class);
    }
}
