<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Foundation\Application;
use Override;

/**
 * The sign-in form's starting values: the local sign-in in the local environment, so a developer signs in with Enter,
 * and empty everywhere else.
 *
 * @implements PageResolver<LoginFormData>
 */
final readonly class LoginFormDataResolver implements PageResolver
{
    public function __construct(
        private Application $app,
        #[Config('journal.web.local_sign_in.email')]
        private string $localEmail,
        #[Config('journal.web.local_sign_in.password')]
        private string $localPassword,
    ) {}

    /**
     * The form filled for the local environment, empty otherwise, with the choice to stay signed in taken.
     */
    #[Override]
    public function resolve(): LoginFormData
    {
        if (! $this->app->isLocal()) {
            return LoginFormData::from(['shouldRemember' => true]);
        }

        return LoginFormData::from([
            'email' => $this->localEmail,
            'password' => $this->localPassword,
            'shouldRemember' => true,
        ]);
    }
}
