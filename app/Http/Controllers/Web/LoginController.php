<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Pages\Login\LoginPage;

/**
 * The sign-in page: its title and the form's starting values; the page lays them out itself.
 */
final readonly class LoginController
{
    public const string PAGE = LoginPage::COMPONENT;

    public function __invoke(): LoginPage
    {
        return LoginPage::from();
    }
}
