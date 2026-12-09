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
 * The owner account setup made, which owns a journal that configures no owner email.
 *
 * @extends AbstractResolver<Option<User>>
 */
final class SetupOwnerResolver extends AbstractResolver
{
    /**
     * @param  UserResolver<Option<User>>  $owner
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(UserResolver::SETUP_OWNER)]
        private readonly UserResolver $owner,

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
        return $this->owner->resolve();
    }
}
