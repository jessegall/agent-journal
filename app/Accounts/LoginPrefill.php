<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Data\LoginInput;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Foundation\Application;

/**
 * What the sign-in form starts with: blank, or on a local development journal its own account, so Enter signs in.
 */
final readonly class LoginPrefill
{
    public function __construct(
        private Application $app,
        #[Config('journal.web.local_sign_in.email')]
        private string $localEmail,
        #[Config('journal.web.local_sign_in.password')]
        private string $localPassword,
    ) {}

    public function current(): LoginInput
    {
        if ($this->app->isLocal()) {
            return LoginInput::filledWith($this->localEmail, $this->localPassword);
        }

        return LoginInput::blank();
    }
}
