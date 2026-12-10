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
 * The owner account setup made, which owns a journal that configures no owner email.
 *
 * @extends AbstractResolver<Option<User>>
 */
final class SetupOwnerResolver extends AbstractResolver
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
     * The resolver of the setup's owner as the journal holds it now.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return Option<User>
     */
    protected function resolveValue(): Option
    {
        return $this->user->setupOwner()->resolve();
    }
}
