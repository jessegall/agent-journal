<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Access\Contracts\SharePolicy;
use App\Actors\Contracts\Actor;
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
    public function __construct(private SharePolicy $policy, #[Resolver] private ShareResolver $shareResolver) {}

    /**
     * @return Option<string>
     */
    public function linkFor(Actor $resolver, string $shareId): Option
    {
        if (! $this->policy->canEdit($resolver)) {
            return None::create();
        }

        return $this->shareResolver->grantedBy($resolver->actorId(), $shareId)->optional()->resolve()->flatMap(fn (Share $share) => $share->ownerUrl());
    }
}
