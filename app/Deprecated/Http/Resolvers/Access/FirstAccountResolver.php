<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Access;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The journal's first account; none while setup has not made one yet.
 *
 * @extends AbstractResolver<Option<User>>
 */
final class FirstAccountResolver extends AbstractResolver
{
    /**
     * @param  UserResolver<Option<User>>  $user
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly UserResolver $user,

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
        return $this->user->firstMade()->exists();
    }

    /**
     * @return Option<User>
     */
    protected function resolveValue(): Option
    {
        return $this->user->firstMade()->resolve();
    }
}
