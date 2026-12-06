<?php

declare(strict_types=1);

namespace App\Http\Pages\Login\Resolvers;

use App\Http\Data\LoginInput;
use App\Http\LoginPrefill;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The sign-in form's starting values: filled in on a local installation, blank elsewhere.
 *
 * @extends PageDataResolver<LoginInput>
 */
#[Scoped]
final class LoginFormResolver extends PageDataResolver
{
    public function __construct(private readonly LoginPrefill $prefill) {}

    protected function resolveValue(): LoginInput
    {
        return $this->prefill->current();
    }
}
