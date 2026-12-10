<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Pages\Contracts\PageResolver;

/**
 * The sign-in form's starting values: empty.
 *
 * @implements PageResolver<LoginFormData>
 */
final readonly class LoginFormResolver implements PageResolver
{
    /**
     * An empty form that does not keep the user signed in.
     */
    public function resolve(): LoginFormData
    {
        return LoginFormData::from(['email' => '', 'password' => '', 'shouldRemember' => false]);
    }
}
