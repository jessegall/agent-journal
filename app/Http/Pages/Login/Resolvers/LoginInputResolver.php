<?php

declare(strict_types=1);

namespace App\Http\Pages\Login\Resolvers;

use App\Accounts\Data\LoginInput;
use App\Web\Contracts\PropertyResolver;
use App\Web\Creation\SurfaceContext;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Foundation\Application;

/** @implements PropertyResolver<LoginInput> */
final readonly class LoginInputResolver implements PropertyResolver
{
    public function __construct(
        private Application $app,
        #[Config('journal.web.local_sign_in.email')]
        private string $localEmail,
        #[Config('journal.web.local_sign_in.password')]
        private string $localPassword,
    ) {}

    public function resolve(SurfaceContext $context): LoginInput
    {
        if ($this->app->isLocal()) {
            return LoginInput::filledWith($this->localEmail, $this->localPassword);
        }

        return LoginInput::blank();
    }
}
