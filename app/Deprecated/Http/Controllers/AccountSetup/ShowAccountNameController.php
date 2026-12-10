<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\AccountSetup;

use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Accounts\Setup\AccountNamePage;
use Inertia\Response;

/**
 * Setup's step that asks for the user's name.
 *
 * @deprecated
 */
final readonly class ShowAccountNameController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountNamePage::class);
    }
}
