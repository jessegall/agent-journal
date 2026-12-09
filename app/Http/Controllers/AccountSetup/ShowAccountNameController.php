<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Http\Controllers\JournalController;
use App\Http\Pages\AccountSetup\AccountNamePage;
use Inertia\Response;

/**
 * Setup's step that asks for the person's name.
 */
final readonly class ShowAccountNameController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(AccountNamePage::class);
    }
}
