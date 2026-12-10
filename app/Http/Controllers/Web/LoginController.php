<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\JournalController;
use App\Http\Pages\Login\LoginPage;
use Inertia\Response;

/**
 * The sign-in page: its title and the form's starting values; the page lays them out itself.
 *
 * @deprecated
 */
final readonly class LoginController extends JournalController
{
    public function __invoke(): Response
    {
        return $this->renderPage(LoginPage::class);
    }
}
