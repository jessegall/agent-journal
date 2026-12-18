<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Engine\Options\None;
use App\Engine\Options\Some;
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
     * The form filled for the local environment, empty otherwise, never keeping the user signed in.
     */
    #[Override]
    public function resolve(): LoginFormData
    {
        $isLocal = $this->app->isLocal();
        $email = $isLocal ? new Some($this->localEmail) : new None();
        $password = $isLocal ? new Some($this->localPassword) : new None();

        return LoginFormData::from(['email' => $email, 'password' => $password, 'shouldRemember' => true]);
    }
}
