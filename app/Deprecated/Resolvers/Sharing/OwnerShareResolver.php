<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Resolvers\Dtos\Support\OwnerShareSelection;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Sharing\ShareResolver;

/**
 * The share of this id granted by the owner; none when the owner granted no such share.
 *
 * @extends AbstractResolver<Option<Share>>
 *
 * @deprecated
 */
final class OwnerShareResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Option<Share>>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ShareResolver $share,

        // ----------[ Dependencies ]----------

        private readonly OwnerShareSelection $page,

    ) {}

    /**
     * The resolver of the owner's share with this id.
     */
    public static function of(string $userId, string $shareId): self
    {
        $selection = new OwnerShareSelection($userId, $shareId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Share>
     */
    protected function resolveValue(): Option
    {
        return $this->share->grantedByOwner($this->page->userId)->byId($this->page->shareId)->resolve();
    }
}
