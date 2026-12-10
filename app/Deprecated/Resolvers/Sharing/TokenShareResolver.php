<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Sharing;

use App\Deprecated\Resolvers\Dtos\Support\TokenDigestSelection;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Sharing\ShareResolver;

/**
 * The share a link token opened, in any project, read by the token's digest; none for a token no share has.
 *
 * @extends AbstractResolver<Option<Share>>
 *
 * @deprecated
 */
final class TokenShareResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Option<Share>>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ShareResolver $share,

        // ----------[ Dependencies ]----------

        private readonly TokenDigestSelection $page,

    ) {}

    /**
     * The resolver of the share this token digest opened.
     */
    public static function of(string $digest): self
    {
        $selection = new TokenDigestSelection($digest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Share>
     */
    protected function resolveValue(): Option
    {
        return $this->share->acrossProjects()->openedByDigest($this->page->digest)->resolve();
    }
}
