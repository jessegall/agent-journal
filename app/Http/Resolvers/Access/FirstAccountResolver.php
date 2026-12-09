<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Access;

use App\Access\Models\User;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The journal's first account; none while setup has not made one yet.
 *
 * @extends AbstractResolver<Option<User>>
 */
final class FirstAccountResolver extends AbstractResolver
{
    /**
     * @param  UserResolver<Option<User>>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(UserResolver::FIRST_MADE)]
        private readonly UserResolver $account,

    ) {}

    /**
     * The resolver of the first account as the journal holds it now.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * Whether the journal has an account, asked without reading it.
     */
    public function exists(): bool
    {
        return $this->account->exists();
    }

    /**
     * @return Option<User>
     */
    protected function resolveValue(): Option
    {
        return $this->account->resolve();
    }
}
