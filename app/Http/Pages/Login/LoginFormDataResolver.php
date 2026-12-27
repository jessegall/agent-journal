<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Override;

/**
 * The sign-in form's starting values: the local sign-in for a developer on the machine the journal runs on, who signs in
 * with Enter, and empty everywhere else.
 *
 * @implements PageResolver<LoginFormData>
 */
final readonly class LoginFormDataResolver implements PageResolver
{
    /**
     * The names under which only the machine itself opens the journal.
     *
     * @var list<string>
     */
    private const array OWN_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    public function __construct(
        private Application $app,
        private Request $request,
        #[Config('journal.web.local_sign_in.email')]
        private string $localEmail,
        #[Config('journal.web.local_sign_in.password')]
        private string $localPassword,
    ) {}

    /**
     * The form filled for a developer on this machine, empty otherwise, with the choice to stay signed in taken.
     */
    #[Override]
    public function resolve(): LoginFormData
    {
        if (! $this->isDeveloperHere()) {
            return LoginFormData::from(['shouldRemember' => true]);
        }

        return LoginFormData::from([
            'email' => $this->localEmail,
            'password' => $this->localPassword,
            'shouldRemember' => true,
        ]);
    }

    /**
     * Whether a journal in development is opened on the machine it runs on.
     */
    private function isDeveloperHere(): bool
    {
        return $this->app->isLocal() && in_array($this->request->getHost(), self::OWN_HOSTS, true);
    }
}
