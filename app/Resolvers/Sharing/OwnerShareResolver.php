<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Dtos\Support\OwnerShareSelection;
use App\Sharing\Models\Share;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The share of this id granted by the owner; none when the owner granted no such share.
 *
 * @extends AbstractResolver<Option<Share>>
 */
final class OwnerShareResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Option<Share>>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('shareId'), Scoped(ShareResolver::GRANTED_BY_OWNER)]
        private readonly ShareResolver $share,

    ) {}

    /**
     * The resolver of the owner's share with this id.
     */
    public static function of(string $ownerUserId, string $shareId): self
    {
        $selection = new OwnerShareSelection($ownerUserId, $shareId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Share>
     */
    protected function resolveValue(): Option
    {
        return $this->share->resolve();
    }
}
