<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Resolvers\Sharing\OwnerShareResolver;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Models\Share;
use PhpOption\None;
use PhpOption\Option;

/**
 * Reads the public address of a share for the owner who granted it, while that owner is still the configured owner
 * and the share is active and unexpired; anyone else, or any other share, gets nothing.
 *
 * @deprecated
 */
final readonly class ShareLinkRevealer
{
    /**
     * @return Option<string>
     */
    public function linkFor(Actor $resolver, string $shareId): Option
    {
        $share = OwnerShareResolver::of($resolver->actorId(), $shareId)->resolve();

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
