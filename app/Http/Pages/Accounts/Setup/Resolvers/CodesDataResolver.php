<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Setup\Resolvers;

use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The backup codes of the signed-in account's two-step sign-in, each good for one sign-in.
 *
 * @extends PageDataResolver<list<string>>
 */
#[Scoped]
final class CodesDataResolver extends PageDataResolver
{
    public function __construct(private readonly SignedInAccountResolver $account) {}

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        return array_values($this->account->resolve()->recoveryCodes());
    }
}
