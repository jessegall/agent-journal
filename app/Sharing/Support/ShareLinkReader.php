<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\Share;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Auth\Access\Gate;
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

        private Gate $gate,

    ) {}

    /**
     * @return Option<string>
     */
    public function linkFor(Actor $resolver, string $shareId): Option
    {
        if ($this->gate->forUser($resolver)->denies(AccessType::EditShares->ability(), Share::class)) {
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
