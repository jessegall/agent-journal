<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Access\Contracts\SharePolicy;
use App\Actors\Contracts\Actor;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\Share;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\None;
use PhpOption\Option;

/**
 * Reads the public address of a share for the owner who granted it, while that owner is still the configured owner
 * and the share is active and unexpired; anyone else, or any other share, gets nothing.
 */
final readonly class ShareLinkReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareResolver $share,

        // ----------[ Dependencies ]----------

        private SharePolicy $policy,

    ) {}

    /**
     * @return Option<string>
     */
    public function linkFor(Actor $resolver, string $shareId): Option
    {
        if (! $this->policy->canEdit($resolver)) {
            return None::create();
        }

        $share = $this->share->grantedBy($resolver->actorId(), $shareId)->optional()->resolve();

        return $share->flatMap(self::ownerUrlOf(...));
    }

    /**
     * The share's public address under its gateway configuration; none for a proposal, which has no gateway yet.
     *
     * @return Option<string>
     */
    private static function ownerUrlOf(Share $share): Option
    {
        if ($share->share_gateway_configuration_id === null) {
            return None::create();
        }

        $configuration = ShareGatewayConfigurationResolver::one($share->share_gateway_configuration_id)->resolve();

        return $share->ownerUrl($configuration);
    }
}
