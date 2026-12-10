<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Setup\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\SignedInAccountResolver;

/**
 * The key the user types into an authenticator app that cannot scan the code, in groups of four.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class TwoFactorKeyDataResolver extends PageDataResolver
{
    public function __construct(private readonly SignedInAccountResolver $account) {}

    protected function resolveValue(): string
    {
        $key = $this->account->resolve()->two_factor_key;

        return implode(' ', str_split($key, 4));
    }
}
