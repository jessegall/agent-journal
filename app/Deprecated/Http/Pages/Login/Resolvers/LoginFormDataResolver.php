<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Login\Resolvers;

use App\Deprecated\Http\Data\LoginInput;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Foundation\Application;

/**
 * The sign-in form's starting values: filled in on a local installation, blank elsewhere.
 *
 * @extends PageDataResolver<LoginInput>
 */
#[Scoped]
final class LoginFormDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly Application $app,
        #[Config('journal.web.local_sign_in.email')]
        private readonly string $localEmail,
        #[Config('journal.web.local_sign_in.password')]
        private readonly string $localPassword,
    ) {}

    protected function resolveValue(): LoginInput
    {
        if ($this->app->isLocal()) {
            return LoginInput::filledWith($this->localEmail, $this->localPassword);
        }

        return LoginInput::blank();
    }
}
