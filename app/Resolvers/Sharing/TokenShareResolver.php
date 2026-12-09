<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Dtos\Support\TokenDigestSelection;
use App\Sharing\Models\Share;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The share a link token opened, in any project, read by the token's digest; none for a token no share has.
 *
 * @extends AbstractResolver<Option<Share>>
 */
final class TokenShareResolver extends AbstractResolver
{
    /**
     * @param  ShareResolver<Option<Share>>  $share
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ShareResolver::ACROSS_PROJECTS), Scoped(ShareResolver::OPENED_BY_DIGEST)]
        private readonly ShareResolver $share,

    ) {}

    /**
     * The resolver of the share this token digest opened.
     */
    public static function of(string $digest): self
    {
        $selection = new TokenDigestSelection($digest);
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
