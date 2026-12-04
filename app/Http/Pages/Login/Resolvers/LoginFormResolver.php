<?php

declare(strict_types=1);

namespace App\Http\Pages\Login\Resolvers;

use App\Http\Data\LoginInput;
use App\Http\LoginPrefill;
use App\Http\Pages\Resolver;

/**
 * The sign-in form's starting values: filled in on a local installation, blank elsewhere.
 *
 * @extends Resolver<LoginInput>
 */
final class LoginFormResolver extends Resolver
{
    public function __construct(private readonly LoginPrefill $prefill) {}

    public function resolve(): LoginInput
    {
        return $this->prefill->current();
    }
}
