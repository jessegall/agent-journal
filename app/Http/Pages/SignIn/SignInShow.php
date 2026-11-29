<?php

declare(strict_types=1);

namespace App\Http\Pages\SignIn;

use App\Accounts\Data\LoginInput;
use App\Support\Layout\DeclaredLayoutData;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\NativePage;

/**
 * The sign-in page: the sign-in form alone, started with the values it is given.
 */
final readonly class SignInShow extends SignInPage
{
    public function of(LoginInput $input): DeclaredLayoutData
    {
        $form = LayoutNativeData::build()->component('web/SignInForm')->props($input)->finish();

        return NativePage::of('sign-in', $form);
    }
}
