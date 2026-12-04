<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Sharing\Data\ShareControlsPartData;
use App\Sharing\Support\ShareLinkReader;

/**
 * What the viewer may do with the share: reveal its link, retry it while it may, revoke it while it runs.
 *
 * @extends Resolver<ShareControlsPartData>
 */
final class ShareControlsResolver extends Resolver
{
    public function __construct(
        private readonly ShareResolver $share,
        private readonly ShareLinkReader $links,
        private readonly CurrentActor $actors,
    ) {}

    public function resolve(): ShareControlsPartData
    {
        $share = $this->share->resolve();

        return ShareControlsPartData::from([
            'id' => $share->id,
            'status' => $share->status,
            'canReveal' => $this->links->linkFor($this->actors->actor(), $share->id)->isDefined(),
            'canRetry' => $share->status->canRetry() && $share->expires_at->isFuture(),
            'canRevoke' => ! $share->status->isTerminal(),
        ]);
    }
}
