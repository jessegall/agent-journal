<?php

declare(strict_types=1);

namespace App\Pages;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

/**
 * The sign-in page: its layout, the sign-in form with its starting values. It sits outside the app shell.
 */
final class LoginPage extends LayoutPageData
{
    /** @use Buildable<LoginPageFields> */
    use Buildable;

    protected const string FIELDS = LoginPageFields::class;
}
